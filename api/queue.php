<?php
// api/queue.php - Central QMS API
ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);

require_once __DIR__ . '/../config/session.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

// Block state-changing requests that come from another website (CSRF).
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !qms_request_is_same_origin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Blocked: this request came from another website.']);
    exit;
}

// Only admin actions use the PHP session. Polling actions (display, staff, guard)
// must not start a session: the session file lock makes every request from the
// same browser wait behind the previous one, which caused long timeouts and
// connection errors when several screens polled at the same time.
if (str_starts_with($action, 'admin_')) {
    qms_start_session();
    if (!in_array($action, ['admin_register', 'admin_login', 'admin_logout'], true)) {
        session_write_close();
    }
}

if (!function_exists('qms_poll_cache_store')) {
    function qms_poll_cache_store(?string $key, string $body): void {
        if ($key === null) return;
        $target = sys_get_temp_dir() . '/qms_poll_' . md5($key) . '.json';
        $tmp = $target . '.' . getmypid() . '.tmp';
        if (@file_put_contents($tmp, $body) !== false) {
            @rename($tmp, $target);
        } else {
            @unlink($tmp);
        }
    }
}

// Short-lived response cache for read-only polling actions. The database is remote,
// so this lets several screens share one result instead of each opening a connection.
// Only one request refreshes an expired entry; other requests get the previous
// cached body instead of piling up on the database.
$pollCacheTtl = [
    'get_display_state' => 3,
    'get_staff_state'   => 3,
    'get_audit_reports' => 3,
    'get_duty_officers' => 15,
];
$pollCacheKey = null;
$pollCacheLock = null;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' && isset($pollCacheTtl[$action])) {
    $cacheParams = $_GET;
    unset($cacheParams['action']);
    ksort($cacheParams);
    $pollCacheKey = $action . '|' . http_build_query($cacheParams);

    $cacheBase = sys_get_temp_dir() . '/qms_poll_' . md5($pollCacheKey);
    $cacheFile = $cacheBase . '.json';
    $cacheTtl = $pollCacheTtl[$action];

    if (is_file($cacheFile)) {
        $cachedBody = @file_get_contents($cacheFile);
        $cacheAge = microtime(true) - (int)@filemtime($cacheFile);
        if (is_string($cachedBody) && $cachedBody !== '') {
            if ($cacheAge < $cacheTtl) {
                echo $cachedBody;
                exit;
            }
            // Entry expired. Try to become the single refresher; if another
            // request is already refreshing, serve the slightly old body.
            $lockHandle = @fopen($cacheBase . '.lock', 'c');
            if ($lockHandle && @flock($lockHandle, LOCK_EX | LOCK_NB)) {
                $pollCacheLock = $lockHandle;
            } elseif ($cacheAge < max(15, $cacheTtl * 5)) {
                echo $cachedBody;
                exit;
            } elseif ($lockHandle) {
                @fclose($lockHandle);
            }
        }
    }
}

// Use the shared persistent connection only for read-only requests. State-changing
// requests get their own connection so transactions never mix.
define('QMS_DB_USE_PERSISTENT', (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') && !str_starts_with($action, 'admin_'));

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/GoogleSheetsApi.php';

// Helper to sanitize inputs
if (!function_exists('input')) {
    function input($key, $default = '') {
        return trim($_POST[$key] ?? $_GET[$key] ?? $default);
    }
}

// Helper to write CSV row with proper escape parameter (compatible with PHP 8.1 - 8.4+)
if (!function_exists('writeCsvRow')) {
    function writeCsvRow($handle, array $fields) {
        fputcsv($handle, $fields, ',', '"', '\\');
    }
}

// Helper to calculate date range based on period type
if (!function_exists('getPeriodDateRange')) {
    function getPeriodDateRange($periodType, $dateVal, $yearVal, $periodNum) {
        $today = date('Y-m-d');
        $currentYear = (int)date('Y');
        $year = !empty($yearVal) ? (int)$yearVal : $currentYear;

    switch ($periodType) {
        case 'daily':
            $targetDate = !empty($dateVal) ? $dateVal : $today;
            return [
                'from' => $targetDate,
                'to' => $targetDate,
                'label' => strtoupper(date('F j, Y', strtotime($targetDate))),
                'subtitle' => date('l, F j, Y', strtotime($targetDate))
            ];

        case 'weekly':
            // If dateVal provided, use week of that date
            $baseTime = !empty($dateVal) ? strtotime($dateVal) : time();
            $monday = date('Y-m-d', strtotime('monday this week', $baseTime));
            $sunday = date('Y-m-d', strtotime('sunday this week', $baseTime));
            return [
                'from' => $monday,
                'to' => $sunday,
                'label' => 'WEEK ' . date('W', $baseTime) . ' (' . strtoupper(date('M d', strtotime($monday))) . ' - ' . strtoupper(date('M d, Y', strtotime($sunday))) . ')',
                'subtitle' => date('F j', strtotime($monday)) . ' to ' . date('F j, Y', strtotime($sunday))
            ];

        case 'monthly':
            $targetMonth = !empty($dateVal) ? $dateVal : date('Y-m'); // e.g. 2026-11
            $firstDay = $targetMonth . '-01';
            $lastDay = date('Y-m-t', strtotime($firstDay));
            return [
                'from' => $firstDay,
                'to' => $lastDay,
                'label' => strtoupper(date('F, Y', strtotime($firstDay))),
                'subtitle' => date('F 1', strtotime($firstDay)) . ' - ' . date('F t, Y', strtotime($firstDay))
            ];

        case 'quarterly':
            $q = !empty($periodNum) ? (int)$periodNum : (int)ceil(date('n') / 3);
            if ($q === 1) {
                $from = "$year-01-01"; $to = "$year-03-31"; $qName = "1ST QUARTER (JAN - MAR)";
            } elseif ($q === 2) {
                $from = "$year-04-01"; $to = "$year-06-30"; $qName = "2ND QUARTER (APR - JUN)";
            } elseif ($q === 3) {
                $from = "$year-07-01"; $to = "$year-09-30"; $qName = "3RD QUARTER (JUL - SEP)";
            } else {
                $from = "$year-10-01"; $to = "$year-12-31"; $qName = "4TH QUARTER (OCT - DEC)";
            }
            return [
                'from' => $from,
                'to' => $to,
                'label' => "$qName, $year",
                'subtitle' => date('M 1', strtotime($from)) . ' to ' . date('M t, Y', strtotime($to))
            ];

        case 'semi_annual':
            $s = !empty($periodNum) ? (int)$periodNum : ((int)date('n') <= 6 ? 1 : 2);
            if ($s === 1) {
                $from = "$year-01-01"; $to = "$year-06-30"; $sName = "1ST SEMESTER (JAN - JUN)";
            } else {
                $from = "$year-07-01"; $to = "$year-12-31"; $sName = "2ND SEMESTER (JUL - DEC)";
            }
            return [
                'from' => $from,
                'to' => $to,
                'label' => "$sName, $year",
                'subtitle' => date('M 1', strtotime($from)) . ' to ' . date('M t, Y', strtotime($to))
            ];

        case 'annual':
            $from = "$year-01-01";
            $to = "$year-12-31";
            return [
                'from' => $from,
                'to' => $to,
                'label' => "CALENDAR YEAR $year",
                'subtitle' => "January 1 to December 31, $year"
            ];

        default: // Custom Range
            $from = !empty(input('date_from')) ? input('date_from') : $today;
            $to = !empty(input('date_to')) ? input('date_to') : $today;
            return [
                'from' => $from,
                'to' => $to,
                'label' => strtoupper(date('M d, Y', strtotime($from))) . ' - ' . strtoupper(date('M d, Y', strtotime($to))),
                'subtitle' => "$from to $to"
            ];
    }
}
}

/**
 * Executes the Daily 8:00 AM Reset.
 * - Safely marks unserved waiting/serving tickets as 'cancelled'.
 * - Clears any test tickets created today before 8:00 AM so queue starts strictly at Ticket #1.
 * - Sets all counters (Counter 1, Counter 2, Cash Counter) to idle (current_queue_id = NULL).
 * - Clears duty officer on counters so morning officers must check in fresh.
 * - Updates last_auto_reset_date & last_auto_reset_time in settings.
 * - Broadcasts a 'reset' event to notify open TV displays and staff screens.
 */
function execute8amDailyReset(PDO $pdo, bool $isManual = false) {
    $today = date('Y-m-d');
    $now = date('Y-m-d H:i:s');
    $time8am = $today . ' 08:00:00';

    $pdo->beginTransaction();

    try {
        // 1. Close lingering unserved tickets strictly from PREVIOUS days (never delete real tickets)
        $pdo->exec("
            UPDATE queues 
            SET status = 'cancelled', completed_at = NOW() 
            WHERE status IN ('waiting', 'serving') AND queue_date < '$today'
        ");

        // 2. Reset all counters to idle & clear duty officers for fresh morning check-in
        $pdo->exec("UPDATE counters SET current_queue_id = NULL, duty_officer = NULL, updated_at = NOW()");

        // 4. Update settings
        $upsert = $pdo->prepare("INSERT INTO settings (setting_key, setting_value, updated_at) VALUES (?, ?, NOW()) ON CONFLICT (setting_key) DO UPDATE SET setting_value = EXCLUDED.setting_value, updated_at = NOW()");
        $upsert->execute(['last_auto_reset_date', $today]);
        $upsert->execute(['last_auto_reset_time', $now]);

        // 5. Broadcast reset event to notify TV display and staff terminals
        $ev = $pdo->prepare("INSERT INTO system_events (counter_id, ticket_num, first_name, event_type, created_at) VALUES (0, 0, 'DAILY_8AM_RESET', 'reset', NOW())");
        $ev->execute();

        $pdo->commit();
        return true;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Lazy check on every API hit:
 * If current time >= 08:00 and auto-reset hasn't run yet today, run it automatically!
 */
function checkAndExecuteDailyAutoReset(PDO $pdo) {
    static $alreadyChecked = false;
    if ($alreadyChecked) return;
    $alreadyChecked = true;

    try {
        $today = date('Y-m-d');
        $currentTime = date('H:i');
        $resetFlagFile = sys_get_temp_dir() . '/qms_auto_reset_' . $today . '.flag';
        if (is_file($resetFlagFile)) {
            return;
        }

        $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('auto_reset_enabled', 'auto_reset_time', 'last_auto_reset_date')");
        $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        $enabled = ($settings['auto_reset_enabled'] ?? '1') === '1';
        $resetTime = $settings['auto_reset_time'] ?? '08:00';
        $lastResetDate = $settings['last_auto_reset_date'] ?? '';

        if (!$enabled) {
            @file_put_contents($resetFlagFile, 'disabled');
            return;
        }

        // If enabled, current time reached reset time, and hasn't run today
        if ($currentTime >= $resetTime) {
            if ($lastResetDate !== $today) {
                execute8amDailyReset($pdo, false);
            }
            @file_put_contents($resetFlagFile, date('c'));
        }
    } catch (Exception $e) {
        // Silently log so regular API call still succeeds
        error_log("Auto-reset error: " . $e->getMessage());
    }
}

if (!function_exists('getCounterServiceType')) {
    /**
     * Maps a counter ID to its serving lane ('PA' for Counter 1 & 2, 'CASH' for Cash Counter 3).
     */
    function getCounterServiceType(int $counterId): string {
        return ($counterId === 3) ? 'CASH' : 'PA';
    }
}

if (!function_exists('getLaneCallOrder')) {
    /**
     * Builds the ordered waiting queue for a lane using the 2 Priority : 1 Regular pattern.
     *
     * @return array<int, array<string, mixed>>
     */
    function getLaneCallOrder(PDO $pdo, string $serviceType, bool $forUpdate = false): array {
        $serviceType = ($serviceType === 'CASH') ? 'CASH' : 'PA';
        $today = date('Y-m-d');

        // Count consecutive priority calls from the last 2 'called' events today in this lane
        $evStmt = $pdo->prepare("
            SELECT is_priority
            FROM system_events
            WHERE event_type = 'called'
              AND service_type = ?
              AND created_at >= ?
            ORDER BY id DESC
            LIMIT 2
        ");
        $evStmt->execute([$serviceType, $today . ' 00:00:00']);
        $recentCalls = $evStmt->fetchAll(PDO::FETCH_COLUMN);

        $streak = 0;
        foreach ($recentCalls as $wasPriority) {
            if ((int)$wasPriority === 1) {
                $streak++;
            } else {
                break;
            }
        }

        $sql = "
            SELECT id, ticket_num, queue_date, first_name, full_name, contact_num,
                   gender, ofw_category, service_type, is_priority, priority_type,
                   priority_note, companion_count, created_at
            FROM queues
            WHERE status = 'waiting' AND service_type = ?
            ORDER BY id ASC
        ";
        if ($forUpdate) {
            $sql .= " FOR UPDATE";
        }

        $qStmt = $pdo->prepare($sql);
        $qStmt->execute([$serviceType]);
        $waiting = $qStmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($waiting)) {
            return [];
        }

        $priorities = [];
        $regulars = [];
        foreach ($waiting as $row) {
            if ((int)($row['is_priority'] ?? 0) === 1) {
                $priorities[] = $row;
            } else {
                $regulars[] = $row;
            }
        }

        $ordered = [];
        $pIdx = 0;
        $rIdx = 0;
        $pCount = count($priorities);
        $rCount = count($regulars);

        while ($pIdx < $pCount || $rIdx < $rCount) {
            if ($pIdx < $pCount && ($streak < 2 || $rIdx >= $rCount)) {
                $ordered[] = $priorities[$pIdx++];
                $streak++;
            } elseif ($rIdx < $rCount) {
                $ordered[] = $regulars[$rIdx++];
                $streak = 0;
            }
        }

        return $ordered;
    }
}

if (!function_exists('getLaneCallOrders')) {
    /**
     * Builds ordered waiting lists for several lanes at once using the same
     * 2 Priority : 1 Regular rule as getLaneCallOrder(). Fetches all lanes with
     * one streak query and one waiting query to cut remote database round trips.
     *
     * @param string[] $lanes
     * @return array<string, array<int, array<string, mixed>>>
     */
    function getLaneCallOrders(PDO $pdo, array $lanes): array {
        $lanes = array_values(array_unique(array_map(static fn($l) => ($l === 'CASH') ? 'CASH' : 'PA', $lanes)));
        $result = [];
        foreach ($lanes as $lane) {
            $result[$lane] = [];
        }
        if (empty($lanes)) {
            return $result;
        }

        $today = date('Y-m-d');
        $placeholders = implode(',', array_fill(0, count($lanes), '?'));

        // Last 2 'called' events today per lane (newest first) for the streak
        $evStmt = $pdo->prepare("
            SELECT service_type, is_priority
            FROM system_events
            WHERE event_type = 'called'
              AND service_type IN ($placeholders)
              AND created_at >= ?
            ORDER BY id DESC
        ");
        $evStmt->execute(array_merge($lanes, [$today . ' 00:00:00']));
        $recentByLane = [];
        foreach ($evStmt->fetchAll(PDO::FETCH_ASSOC) as $ev) {
            $lane = $ev['service_type'];
            if (!isset($recentByLane[$lane])) {
                $recentByLane[$lane] = [];
            }
            if (count($recentByLane[$lane]) < 2) {
                $recentByLane[$lane][] = (int)$ev['is_priority'];
            }
        }

        // All waiting tickets for these lanes in one query
        $qStmt = $pdo->prepare("
            SELECT id, ticket_num, queue_date, first_name, full_name, contact_num,
                   gender, ofw_category, service_type, is_priority, priority_type,
                   priority_note, companion_count, created_at
            FROM queues
            WHERE status = 'waiting' AND service_type IN ($placeholders)
            ORDER BY id ASC
        ");
        $qStmt->execute($lanes);
        $waitingByLane = [];
        foreach ($qStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $waitingByLane[$row['service_type']][] = $row;
        }

        foreach ($lanes as $lane) {
            $streak = 0;
            foreach ($recentByLane[$lane] ?? [] as $wasPriority) {
                if ($wasPriority === 1) {
                    $streak++;
                } else {
                    break;
                }
            }

            $priorities = [];
            $regulars = [];
            foreach ($waitingByLane[$lane] ?? [] as $row) {
                if ((int)($row['is_priority'] ?? 0) === 1) {
                    $priorities[] = $row;
                } else {
                    $regulars[] = $row;
                }
            }

            $ordered = [];
            $pIdx = 0;
            $rIdx = 0;
            $pCount = count($priorities);
            $rCount = count($regulars);

            while ($pIdx < $pCount || $rIdx < $rCount) {
                if ($pIdx < $pCount && ($streak < 2 || $rIdx >= $rCount)) {
                    $ordered[] = $priorities[$pIdx++];
                    $streak++;
                } elseif ($rIdx < $rCount) {
                    $ordered[] = $regulars[$rIdx++];
                    $streak = 0;
                }
            }

            $result[$lane] = $ordered;
        }

        return $result;
    }
}

try {
    // Automatically trigger daily 8:00 AM reset if scheduled
    checkAndExecuteDailyAutoReset($pdo);

    switch ($action) {

        // ==========================================
        // 1. GUARD: ISSUE A NEW TICKET
        // ==========================================
        case 'issue_ticket':
            $fullName = strtoupper(trim(input('full_name', input('first_name'))));
            $firstName = strtoupper(trim(input('first_name')));
            if (empty($firstName) && !empty($fullName)) {
                $parts = preg_split('/\s+/', $fullName);
                $firstName = $parts[0];
            }
            if (empty($fullName) && !empty($firstName)) {
                $fullName = $firstName;
            }

            if (empty($fullName)) {
                echo json_encode(['success' => false, 'message' => 'Please enter client name.']);
                exit;
            }

            $rawContact = trim(input('contact_num', ''));
            $contactNum = '';
            if (!empty($rawContact)) {
                $digits = preg_replace('/[^0-9]/', '', $rawContact);
                if (str_starts_with($digits, '639') && strlen($digits) === 12) {
                    $digits = '0' . substr($digits, 2);
                } elseif (strlen($digits) === 10 && str_starts_with($digits, '9')) {
                    $digits = '0' . $digits;
                }
                if (strlen($digits) === 11 && (str_starts_with($digits, '09') || str_starts_with($digits, '08'))) {
                    $contactNum = substr($digits, 0, 4) . '-' . substr($digits, 4, 3) . '-' . substr($digits, 7, 4);
                } else {
                    $contactNum = $rawContact;
                }
            }
            $companionCount = max(0, (int)input('companion_count', 0));
            $gender = in_array(input('gender'), ['Male', 'Female']) ? input('gender') : 'Male';
            $ofwCategory = in_array(input('ofw_category'), ['Land-Based', 'Sea-Based']) ? input('ofw_category') : 'Land-Based';

            $rawServiceType = strtoupper(trim(input('service_type', 'PA')));
            $serviceType = in_array($rawServiceType, ['PA', 'CASH']) ? $rawServiceType : 'PA';

            $isPriority = ((int)input('is_priority', 0) === 1) ? 1 : 0;
            $rawPriorityType = strtoupper(trim(input('priority_type', '')));
            $allowedPriorities = ['PWD', 'SENIOR', 'PREGNANT', 'OTHER'];
            if ($isPriority === 1) {
                if (!in_array($rawPriorityType, $allowedPriorities)) {
                    echo json_encode(['success' => false, 'message' => 'Please select a valid priority category.']);
                    exit;
                }
                $priorityType = $rawPriorityType;
                $rawNote = trim(input('priority_note', ''));
                $priorityNote = ($priorityType === 'OTHER' && !empty($rawNote))
                    ? mb_substr($rawNote, 0, 100)
                    : null;
            } else {
                $priorityType = null;
                $priorityNote = null;
            }

            $today = date('Y-m-d');
            $customNum = (int)input('ticket_num', 0);

            $pdo->beginTransaction();

            // Serialize ticket numbering per date to prevent duplicate ticket_num under concurrent kiosk requests
            $lockStmt = $pdo->prepare("SELECT pg_advisory_xact_lock(hashtext(?))");
            $lockStmt->execute(['qms_issue_ticket_' . $today]);

            if ($customNum > 0) {
                $ticketNum = $customNum;
            } else {
                // Calculate next ticket number for today
                $stmt = $pdo->prepare("SELECT COALESCE(MAX(ticket_num), 0) + 1 AS next_ticket FROM queues WHERE queue_date = ?");
                $stmt->execute([$today]);
                $ticketNum = (int)$stmt->fetchColumn();
            }

            $insertStmt = $pdo->prepare("
                INSERT INTO queues (ticket_num, queue_date, first_name, full_name, contact_num, gender, ofw_category, service_type, is_priority, priority_type, priority_note, companion_count, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'waiting', NOW())
                RETURNING id
            ");
            $insertStmt->execute([$ticketNum, $today, $firstName, $fullName, $contactNum, $gender, $ofwCategory, $serviceType, $isPriority, $priorityType, $priorityNote, $companionCount]);
            $queueId = (int)$insertStmt->fetchColumn();

            // Lane waiting count
            $waitCountStmt = $pdo->prepare("SELECT COUNT(*) FROM queues WHERE status = 'waiting' AND service_type = ?");
            $waitCountStmt->execute([$serviceType]);
            $waitingCount = (int)$waitCountStmt->fetchColumn();

            $pdo->commit();

            echo json_encode([
                'success' => true,
                'data' => [
                    'id' => $queueId,
                    'ticket_num' => $ticketNum,
                    'first_name' => $firstName,
                    'full_name' => $fullName,
                    'contact_num' => $contactNum,
                    'gender' => $gender,
                    'ofw_category' => $ofwCategory,
                    'service_type' => $serviceType,
                    'is_priority' => $isPriority,
                    'priority_type' => $priorityType,
                    'priority_note' => $priorityNote,
                    'companion_count' => $companionCount,
                    'queue_date' => $today,
                    'created_at' => date('h:i A'),
                    'waiting_count' => $waitingCount
                ]
            ]);
            break;

        // ==========================================
        // 1b. GUARD: UPDATE WAITING TICKET LANE OR PRIORITY
        // ==========================================
        case 'update_waiting_ticket':
            $queueId = (int)input('queue_id', 0);
            if ($queueId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid ticket ID.']);
                exit;
            }

            $rawServiceType = strtoupper(trim(input('service_type', 'PA')));
            $serviceType = in_array($rawServiceType, ['PA', 'CASH']) ? $rawServiceType : 'PA';
            $isPriority = ((int)input('is_priority', 0) === 1) ? 1 : 0;
            $rawPriorityType = strtoupper(trim(input('priority_type', '')));
            $allowedPriorities = ['PWD', 'SENIOR', 'PREGNANT', 'OTHER'];

            if ($isPriority === 1) {
                if (!in_array($rawPriorityType, $allowedPriorities)) {
                    echo json_encode(['success' => false, 'message' => 'Please select a valid priority category.']);
                    exit;
                }
                $priorityType = $rawPriorityType;
                $rawNote = trim(input('priority_note', ''));
                $priorityNote = ($priorityType === 'OTHER' && !empty($rawNote)) ? mb_substr($rawNote, 0, 100) : null;
            } else {
                $priorityType = null;
                $priorityNote = null;
            }

            $upStmt = $pdo->prepare("
                UPDATE queues
                SET service_type = ?, is_priority = ?, priority_type = ?, priority_note = ?
                WHERE id = ? AND status = 'waiting'
            ");
            $upStmt->execute([$serviceType, $isPriority, $priorityType, $priorityNote, $queueId]);

            if ($upStmt->rowCount() === 0) {
                // Check if row exists and is simply no longer waiting
                $chk = $pdo->prepare("SELECT status FROM queues WHERE id = ?");
                $chk->execute([$queueId]);
                $st = $chk->fetchColumn();
                if (!$st) {
                    echo json_encode(['success' => false, 'message' => 'Ticket not found.']);
                } elseif ($st !== 'waiting') {
                    echo json_encode(['success' => false, 'message' => 'Only waiting tickets can be updated.']);
                } else {
                    echo json_encode(['success' => true, 'message' => 'No changes made.']);
                }
                exit;
            }

            echo json_encode(['success' => true, 'message' => 'Ticket queue assignment updated.']);
            break;

        // ==========================================
        // 2. TV DISPLAY: GET CURRENT NOW SERVING STATE
        // ==========================================
        case 'get_display_state':
            // Counters + latest call event + total served in one round trip
            $today = date('Y-m-d');
            $cutoff15s = date('Y-m-d H:i:s', time() - 15);
            $stateStmt = $pdo->prepare("
                SELECT
                    (SELECT json_agg(row_to_json(c)) FROM (
                        SELECT q.*, c.id AS c_id, c.name AS counter_name
                        FROM counters c
                        LEFT JOIN queues q ON c.current_queue_id = q.id AND q.status = 'serving'
                        WHERE c.id IN (1, 2, 3)
                        ORDER BY c.id ASC
                    ) c) AS counters_json,
                    (SELECT row_to_json(e) FROM (
                        SELECT id, counter_id, ticket_num, first_name, event_type, service_type, is_priority, priority_type, created_at
                        FROM system_events
                        WHERE created_at >= ?
                        ORDER BY id DESC
                        LIMIT 1
                    ) e) AS event_json,
                    (SELECT COUNT(*) FROM queues WHERE queue_date = ? AND status = 'completed') AS total_served
            ");
            $stateStmt->execute([$cutoff15s, $today]);
            $stateRow = $stateStmt->fetch(PDO::FETCH_ASSOC) ?: [];

            $counterRows = json_decode($stateRow['counters_json'] ?? '[]', true) ?: [];
            $countersById = [];
            foreach ($counterRows as $cr) {
                $countersById[(int)$cr['c_id']] = $cr;
            }
            $counter1 = $countersById[1] ?? null;
            $counter2 = $countersById[2] ?? null;
            $counter3 = $countersById[3] ?? null;

            $latestEvent = !empty($stateRow['event_json']) ? json_decode($stateRow['event_json'], true) : null;
            $totalServedToday = (int)($stateRow['total_served'] ?? 0);

            // Ordered upcoming lists per lane using the shared 2 Priority : 1 Regular rule
            $laneOrders = getLaneCallOrders($pdo, ['PA', 'CASH']);
            $upcomingPa = array_slice($laneOrders['PA'], 0, 6);
            $upcomingCash = array_slice($laneOrders['CASH'], 0, 6);

            // Latest 5 issued waiting tickets (for Guard Recent Tickets feed)
            $recStmt = $pdo->query("
                SELECT id, ticket_num, first_name, full_name, service_type, is_priority, priority_type, priority_note, created_at
                FROM queues
                WHERE status = 'waiting'
                ORDER BY id DESC
                LIMIT 5
            ");
            $recentWaiting = $recStmt->fetchAll(PDO::FETCH_ASSOC);

            // Backward-compatible combined upcoming (PA first then Cash, or interleaved)
            $upcoming = array_slice(array_merge($upcomingPa, $upcomingCash), 0, 6);

            $payload = json_encode([
                'success' => true,
                'counter1' => $counter1 && $counter1['id'] ? $counter1 : null,
                'counter2' => $counter2 && $counter2['id'] ? $counter2 : null,
                'counter3' => $counter3 && $counter3['id'] ? $counter3 : null,
                'upcoming' => $upcoming,
                'upcoming_pa' => $upcomingPa,
                'upcoming_cash' => $upcomingCash,
                'recent_waiting' => $recentWaiting,
                'latest_event' => $latestEvent ?: null,
                'total_served' => $totalServedToday,
                'server_time' => date('h:i:s A'),
                'server_date' => date('l, F j, Y')
            ]);
            qms_poll_cache_store($pollCacheKey, $payload);
            echo $payload;
            break;

        // ==========================================
        // 3. STAFF: CALL NEXT (ATOMIC PER LANE WITH 2P:1R PATTERN)
        // ==========================================
        case 'call_next':
            $counterId = (int)input('counter_id');
            if (!in_array($counterId, [1, 2, 3])) {
                echo json_encode(['success' => false, 'message' => 'Invalid counter ID.']);
                exit;
            }

            $lane = getCounterServiceType($counterId);
            $lockName = 'qms_lane_' . $lane;

            try {
                $pdo->beginTransaction();
                $lockStmt = $pdo->prepare("SELECT pg_advisory_xact_lock(hashtext(?))");
                $lockStmt->execute([$lockName]);

                // Auto-complete any existing ticket currently serving on this counter
                $completeOld = $pdo->prepare("
                    UPDATE queues 
                    SET status = 'completed', completed_at = NOW() 
                    WHERE counter_id = ? AND status = 'serving'
                ");
                $completeOld->execute([$counterId]);

                // Select next waiting ticket for this lane using the shared 2 Priority : 1 Regular order
                $ordered = getLaneCallOrder($pdo, $lane, true);
                $next = $ordered[0] ?? null;

                if (!$next) {
                    // Set counter idle
                    $idleStmt = $pdo->prepare("UPDATE counters SET current_queue_id = NULL, updated_at = NOW() WHERE id = ?");
                    $idleStmt->execute([$counterId]);
                    $pdo->commit();

                    $emptyMsg = ($lane === 'CASH')
                        ? 'No Cash Counter clients currently waiting in queue.'
                        : 'No PA Counter clients currently waiting in queue.';
                    echo json_encode(['success' => false, 'message' => $emptyMsg]);
                    exit;
                }

                // Assign next to this counter
                $assignStmt = $pdo->prepare("
                    UPDATE queues 
                    SET status = 'serving', 
                        counter_id = ?, 
                        called_at = NOW(), 
                        called_count = called_count + 1 
                    WHERE id = ?
                ");
                $assignStmt->execute([$counterId, $next['id']]);

                // Update counter record
                $cntStmt = $pdo->prepare("UPDATE counters SET current_queue_id = ?, updated_at = NOW() WHERE id = ?");
                $cntStmt->execute([$next['id'], $counterId]);

                // Insert system event for display chime, TTS, and 2P:1R streak tracking
                $evStmt = $pdo->prepare("
                    INSERT INTO system_events (counter_id, ticket_num, first_name, event_type, service_type, is_priority, priority_type, created_at)
                    VALUES (?, ?, ?, 'called', ?, ?, ?, NOW())
                ");
                $evStmt->execute([
                    $counterId,
                    $next['ticket_num'],
                    $next['first_name'],
                    $lane,
                    (int)($next['is_priority'] ?? 0),
                    $next['priority_type'] ?? null
                ]);

                $pdo->commit();

                echo json_encode([
                    'success' => true,
                    'data' => [
                        'id' => $next['id'],
                        'ticket_num' => $next['ticket_num'],
                        'first_name' => $next['first_name'],
                        'counter_id' => $counterId,
                        'service_type' => $lane,
                        'is_priority' => (int)($next['is_priority'] ?? 0),
                        'priority_type' => $next['priority_type'] ?? null,
                        'priority_note' => $next['priority_note'] ?? null
                    ]
                ]);
            } finally {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
            }
            break;

        // ==========================================
        // 4. STAFF: RECALL / RING AGAIN
        // ==========================================
        case 'recall':
            $counterId = (int)input('counter_id');
            if (!in_array($counterId, [1, 2, 3])) {
                echo json_encode(['success' => false, 'message' => 'Invalid counter ID.']);
                exit;
            }

            // Get current serving
            $stmt = $pdo->prepare("
                SELECT id, ticket_num, first_name, service_type, is_priority, priority_type 
                FROM queues 
                WHERE counter_id = ? AND status = 'serving' 
                LIMIT 1
            ");
            $stmt->execute([$counterId]);
            $current = $stmt->fetch();

            if (!$current) {
                $counterLabel = ($counterId === 3) ? 'Cash Counter' : 'Counter ' . $counterId;
                echo json_encode(['success' => false, 'message' => 'No active client currently being served at ' . $counterLabel]);
                exit;
            }

            // Increment call count
            $up = $pdo->prepare("UPDATE queues SET called_count = called_count + 1 WHERE id = ?");
            $up->execute([$current['id']]);

            // Trigger announcement event ('recalled' does NOT affect 2P:1R streak)
            $ev = $pdo->prepare("
                INSERT INTO system_events (counter_id, ticket_num, first_name, event_type, service_type, is_priority, priority_type, created_at)
                VALUES (?, ?, ?, 'recalled', ?, ?, ?, NOW())
            ");
            $ev->execute([
                $counterId,
                $current['ticket_num'],
                $current['first_name'],
                $current['service_type'] ?? getCounterServiceType($counterId),
                (int)($current['is_priority'] ?? 0),
                $current['priority_type'] ?? null
            ]);

            echo json_encode([
                'success' => true,
                'message' => 'Recalled ' . $current['first_name'],
                'data' => $current
            ]);
            break;

        // ==========================================
        // 5. STAFF: COMPLETE TRANSACTION (BASIC)
        // ==========================================
        case 'complete':
            $counterId = (int)input('counter_id');

            $stmt = $pdo->prepare("
                UPDATE queues 
                SET status = 'completed', completed_at = NOW() 
                WHERE counter_id = ? AND status = 'serving'
            ");
            $stmt->execute([$counterId]);

            $cntStmt = $pdo->prepare("UPDATE counters SET current_queue_id = NULL, updated_at = NOW() WHERE id = ?");
            $cntStmt->execute([$counterId]);

            echo json_encode(['success' => true, 'message' => 'Transaction marked as completed.']);
            break;

        // ==========================================
        // 5b. STAFF: GET SERVICE CATALOG
        // ==========================================
        case 'get_service_catalog':
            $catCacheFile = sys_get_temp_dir() . '/qms_service_catalog.json';
            $all = null;
            if (is_file($catCacheFile) && (time() - filemtime($catCacheFile)) < 300) {
                $cachedCat = json_decode((string)file_get_contents($catCacheFile), true);
                if (is_array($cachedCat) && !empty($cachedCat)) {
                    $all = $cachedCat;
                }
            }
            if ($all === null) {
                $stmt = $pdo->query("SELECT id, category, service_name, sort_order FROM pacd_service_catalog WHERE is_active = 1 ORDER BY sort_order ASC, id ASC");
                $all = $stmt->fetchAll();
                @file_put_contents($catCacheFile, json_encode($all));
            }
            $grouped = [];
            foreach ($all as $item) {
                $grouped[$item['category']][] = $item;
            }
            echo json_encode([
                'success' => true,
                'catalog' => $all,
                'grouped' => $grouped
            ]);
            break;

        // ==========================================
        // 5c. STAFF: COMPLETE TRANSACTION WITH MULTIPLE PACD SERVICES
        // ==========================================
        case 'complete_with_services':
            $counterId = (int)input('counter_id');
            $queueId = (int)input('queue_id');
            $dutyOfficer = trim(input('duty_officer', 'Duty Officer'));
            $remarks = trim(input('remarks', ''));
            // Only override demographics when the counter actually sent a value;
            // otherwise keep what the guard registered for this client.
            $genderInput = trim((string)input('gender', ''));
            $gender = in_array($genderInput, ['Male', 'Female'], true) ? $genderInput : null;
            $ofwCategoryInput = trim((string)input('ofw_category', ''));
            $ofwCategory = in_array($ofwCategoryInput, ['Land-Based', 'Sea-Based'], true) ? $ofwCategoryInput : null;
            $servicesRaw = input('services', '[]');
            $servicesList = is_array($servicesRaw) ? $servicesRaw : (json_decode($servicesRaw, true) ?: []);

            $pdo->beginTransaction();

            if ($queueId <= 0) {
                $qStmt = $pdo->prepare("SELECT id FROM queues WHERE counter_id = ? AND status = 'serving' LIMIT 1");
                $qStmt->execute([$counterId]);
                $queueId = (int)$qStmt->fetchColumn();
            }

            if (!$queueId) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'message' => 'No active client to complete.']);
                exit;
            }

            // Update queue record
            $upq = $pdo->prepare("
                UPDATE queues 
                SET status = 'completed', 
                    completed_at = NOW(),
                    gender = COALESCE(?, gender),
                    ofw_category = COALESCE(?, ofw_category)
                WHERE id = ?
            ");
            $upq->execute([$gender, $ofwCategory, $queueId]);

            // Clear counter
            $cntStmt = $pdo->prepare("UPDATE counters SET current_queue_id = NULL, updated_at = NOW() WHERE id = ?");
            $cntStmt->execute([$counterId]);

            // Fetch queue client info
            $qRowStmt = $pdo->prepare("SELECT * FROM queues WHERE id = ?");
            $qRowStmt->execute([$queueId]);
            $qRow = $qRowStmt->fetch();

            // Resolve demographics from the stored client record when not overridden
            if ($gender === null) {
                $gender = in_array($qRow['gender'] ?? '', ['Male', 'Female'], true) ? $qRow['gender'] : 'Male';
            }
            if ($ofwCategory === null) {
                $ofwCategory = in_array($qRow['ofw_category'] ?? '', ['Land-Based', 'Sea-Based'], true) ? $qRow['ofw_category'] : 'Land-Based';
            }

            $clientName = $qRow['full_name'] ?? $qRow['first_name'] ?? '';
            $contactNum = $qRow['contact_num'] ?? '';
            $ticketNum = $qRow['ticket_num'] ?? 0;
            $companionCount = (int)($qRow['companion_count'] ?? 0);

            $today = date('Y-m-d');
            $insSrv = $pdo->prepare("
                INSERT INTO pacd_client_services (
                    queue_id, service_id, service_category, service_name, action_type,
                    gender, ofw_category, companion_count, counter_id, duty_officer, remarks, service_date
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            foreach ($servicesList as $s) {
                $srvId = !empty($s['service_id']) ? (int)$s['service_id'] : null;
                $srvCat = trim($s['service_category'] ?? 'OTHERS');
                $srvName = trim($s['service_name'] ?? '');
                $actType = in_array($s['action_type'] ?? '', ['Inquired', 'Offered', 'Availed']) ? $s['action_type'] : 'Inquired';

                if (!empty($srvName)) {
                    $insSrv->execute([
                        $queueId,
                        $srvId,
                        $srvCat,
                        $srvName,
                        $actType,
                        $gender,
                        $ofwCategory,
                        $companionCount,
                        $counterId,
                        $dutyOfficer,
                        $remarks,
                        $today
                    ]);
                }
            }

            $pdo->commit();

            // 1. Direct OHRIS Service Account sync if available
            $sheetId = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'gsheet_id'")->fetchColumn() ?: '1V3K0RgFG9N-JRrcmwRMy5eLXGaTvw4Cizfj9jH2iLow';

            echo json_encode([
                'success' => true, 
                'message' => 'Transaction completed and ' . count($servicesList) . ' service(s) recorded successfully.'
            ]);

            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            }

            if (class_exists('GoogleSheetsApi') && GoogleSheetsApi::isConfigured() && !empty($sheetId)) {
                foreach ($servicesList as $s) {
                    try {
                        $ok = GoogleSheetsApi::appendRow($sheetId, 'PACD_LOGS!A:K', [
                            date('d/m/Y H:i:s'),
                            $today,
                            $ticketNum,
                            $clientName,
                            $contactNum,
                            $gender,
                            $ofwCategory,
                            $s['service_category'] ?? 'OTHERS',
                            $s['service_name'] ?? '',
                            $s['action_type'] ?? 'Inquired',
                            $dutyOfficer
                        ]);
                        if (!$ok) {
                            error_log('QMS GoogleSheetsApi::appendRow failed for queue_id=' . $queueId);
                        }
                    } catch (Throwable $gsErr) {
                        error_log('QMS GoogleSheetsApi error: ' . $gsErr->getMessage());
                    }
                }
            }
            break;

        // ==========================================
        // 5d. PSD MONITORING: GET MATRIX REPORT
        // ==========================================
        case 'get_psd_report':
            $periodType = input('period_type', 'monthly');
            $dateVal = input('date_value', date('Y-m'));
            $yearVal = input('year_value', date('Y'));
            $periodNum = input('period_num', '');

            $range = getPeriodDateRange($periodType, $dateVal, $yearVal, $periodNum);
            $dateFrom = $range['from'];
            $dateTo = $range['to'];

            // 1. Fetch official catalog (cached locally for 5 minutes since catalog is static)
            $catCacheFile = sys_get_temp_dir() . '/qms_service_catalog.json';
            $catalog = null;
            if (is_file($catCacheFile) && (time() - filemtime($catCacheFile)) < 300) {
                $cachedCat = json_decode((string)file_get_contents($catCacheFile), true);
                if (is_array($cachedCat) && !empty($cachedCat)) {
                    $catalog = $cachedCat;
                }
            }
            if ($catalog === null) {
                $catStmt = $pdo->query("SELECT id, category, service_name, sort_order FROM pacd_service_catalog WHERE is_active = 1 ORDER BY sort_order ASC, id ASC");
                $catalog = $catStmt->fetchAll();
                @file_put_contents($catCacheFile, json_encode($catalog));
            }

            // 2. Fetch service records aggregated for the period
            $aggStmt = $pdo->prepare("
                SELECT 
                    service_name,
                    service_category,
                    SUM(CASE WHEN gender = 'Male' AND ofw_category = 'Land-Based' THEN 1 ELSE 0 END) AS male_land,
                    SUM(CASE WHEN gender = 'Male' AND ofw_category = 'Sea-Based' THEN 1 ELSE 0 END) AS male_sea,
                    SUM(CASE WHEN gender = 'Female' AND ofw_category = 'Land-Based' THEN 1 ELSE 0 END) AS female_land,
                    SUM(CASE WHEN gender = 'Female' AND ofw_category = 'Sea-Based' THEN 1 ELSE 0 END) AS female_sea,
                    COUNT(*) AS total_services
                FROM pacd_client_services
                WHERE service_date BETWEEN ? AND ?
                GROUP BY service_name, service_category
            ");
            $aggStmt->execute([$dateFrom, $dateTo]);
            $aggRows = $aggStmt->fetchAll();

            // Index aggRows by category and service_name
            $aggIndex = [];
            foreach ($aggRows as $ar) {
                $k = trim($ar['service_category']) . '|||' . trim($ar['service_name']);
                $aggIndex[$k] = $ar;
            }

            // Build matrix structure grouped by official categories
            $categoriesOrder = [
                'EDUCATIONAL AND TRAINING & SCHOLARSHIPS PROGRAM',
                'SOCIAL PROTECTION AND WELFARE SERVICES',
                'REPATRIATION RELATED SERVICES',
                'MEMBERSHIP PROMOTION',
                'OTHERS'
            ];

            $reportData = [];
            $seenKeys = [];

            // Initialize categories in report
            foreach ($categoriesOrder as $cat) {
                $reportData[$cat] = [
                    'category' => $cat,
                    'items' => [],
                    'subtotal' => [
                        'male_land' => 0,
                        'male_sea' => 0,
                        'male_total' => 0,
                        'female_land' => 0,
                        'female_sea' => 0,
                        'female_total' => 0,
                        'total_services' => 0
                    ]
                ];
            }

            // Populate catalog items
            foreach ($catalog as $catItem) {
                $cat = $catItem['category'];
                $sName = $catItem['service_name'];
                $k = $cat . '|||' . $sName;
                $seenKeys[$k] = true;

                $maleLand = (int)($aggIndex[$k]['male_land'] ?? 0);
                $maleSea = (int)($aggIndex[$k]['male_sea'] ?? 0);
                $maleTotal = $maleLand + $maleSea;
                $femaleLand = (int)($aggIndex[$k]['female_land'] ?? 0);
                $femaleSea = (int)($aggIndex[$k]['female_sea'] ?? 0);
                $femaleTotal = $femaleLand + $femaleSea;
                $totalServices = $maleTotal + $femaleTotal;

                if (!isset($reportData[$cat])) {
                    $reportData[$cat] = [
                        'category' => $cat,
                        'items' => [],
                        'subtotal' => ['male_land' => 0, 'male_sea' => 0, 'male_total' => 0, 'female_land' => 0, 'female_sea' => 0, 'female_total' => 0, 'total_services' => 0]
                    ];
                }

                $reportData[$cat]['items'][] = [
                    'id' => $catItem['id'],
                    'service_name' => $sName,
                    'male_land' => $maleLand,
                    'male_sea' => $maleSea,
                    'male_total' => $maleTotal,
                    'female_land' => $femaleLand,
                    'female_sea' => $femaleSea,
                    'female_total' => $femaleTotal,
                    'total_services' => $totalServices
                ];

                $reportData[$cat]['subtotal']['male_land'] += $maleLand;
                $reportData[$cat]['subtotal']['male_sea'] += $maleSea;
                $reportData[$cat]['subtotal']['male_total'] += $maleTotal;
                $reportData[$cat]['subtotal']['female_land'] += $femaleLand;
                $reportData[$cat]['subtotal']['female_sea'] += $femaleSea;
                $reportData[$cat]['subtotal']['female_total'] += $femaleTotal;
                $reportData[$cat]['subtotal']['total_services'] += $totalServices;
            }

            // Add any custom service recorded that wasn't in catalog
            foreach ($aggRows as $ar) {
                $k = trim($ar['service_category']) . '|||' . trim($ar['service_name']);
                if (!isset($seenKeys[$k])) {
                    $cat = trim($ar['service_category']);
                    if (!isset($reportData[$cat])) $cat = 'OTHERS';

                    $maleLand = (int)$ar['male_land'];
                    $maleSea = (int)$ar['male_sea'];
                    $maleTotal = $maleLand + $maleSea;
                    $femaleLand = (int)$ar['female_land'];
                    $femaleSea = (int)$ar['female_sea'];
                    $femaleTotal = $femaleLand + $femaleSea;
                    $totalServices = (int)$ar['total_services'];

                    $reportData[$cat]['items'][] = [
                        'id' => null,
                        'service_name' => $ar['service_name'],
                        'male_land' => $maleLand,
                        'male_sea' => $maleSea,
                        'male_total' => $maleTotal,
                        'female_land' => $femaleLand,
                        'female_sea' => $femaleSea,
                        'female_total' => $femaleTotal,
                        'total_services' => $totalServices
                    ];

                    $reportData[$cat]['subtotal']['male_land'] += $maleLand;
                    $reportData[$cat]['subtotal']['male_sea'] += $maleSea;
                    $reportData[$cat]['subtotal']['male_total'] += $maleTotal;
                    $reportData[$cat]['subtotal']['female_land'] += $femaleLand;
                    $reportData[$cat]['subtotal']['female_sea'] += $femaleSea;
                    $reportData[$cat]['subtotal']['female_total'] += $femaleTotal;
                    $reportData[$cat]['subtotal']['total_services'] += $totalServices;
                }
            }

            // Calculate Grand Total
            $grandTotal = [
                'male_land' => 0,
                'male_sea' => 0,
                'male_total' => 0,
                'female_land' => 0,
                'female_sea' => 0,
                'female_total' => 0,
                'total_services' => 0
            ];

            foreach ($reportData as $catData) {
                $grandTotal['male_land'] += $catData['subtotal']['male_land'];
                $grandTotal['male_sea'] += $catData['subtotal']['male_sea'];
                $grandTotal['male_total'] += $catData['subtotal']['male_total'];
                $grandTotal['female_land'] += $catData['subtotal']['female_land'];
                $grandTotal['female_sea'] += $catData['subtotal']['female_sea'];
                $grandTotal['female_total'] += $catData['subtotal']['female_total'];
                $grandTotal['total_services'] += $catData['subtotal']['total_services'];
            }

            // Unique clients served count & active duty officers in a single query
            $metaStmt = $pdo->prepare("
                SELECT
                    COUNT(DISTINCT queue_id) AS unique_clients,
                    STRING_AGG(DISTINCT NULLIF(TRIM(duty_officer), ''), '|||') AS duty_officers_list
                FROM pacd_client_services
                WHERE service_date BETWEEN ? AND ?
            ");
            $metaStmt->execute([$dateFrom, $dateTo]);
            $metaRow = $metaStmt->fetch();
            $uniqueClients = (int)($metaRow['unique_clients'] ?? 0);
            $dutyOfficers = !empty($metaRow['duty_officers_list'])
                ? array_values(array_filter(explode('|||', $metaRow['duty_officers_list'])))
                : [];

            echo json_encode([
                'success' => true,
                'period' => $range,
                'period_type' => $periodType,
                'categories' => array_values($reportData),
                'grand_total' => $grandTotal,
                'unique_clients' => $uniqueClients,
                'duty_officers' => $dutyOfficers
            ]);
            break;

        // ==========================================
        // 5e. PSD MONITORING: EXPORT TO CSV / EXCEL
        // ==========================================
        case 'export_psd_csv':
            ini_set('display_errors', '0');
            error_reporting(0);

            $periodType = input('period_type', 'monthly');
            $dateVal = input('date_value', date('Y-m'));
            $yearVal = input('year_value', date('Y'));
            $periodNum = input('period_num', '');

            $range = getPeriodDateRange($periodType, $dateVal, $yearVal, $periodNum);
            $dateFrom = $range['from'];
            $dateTo = $range['to'];
            $periodLabel = $range['label'];

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="PACD_Monitoring_' . str_replace([' ', ',', '-', '(', ')'], '_', $periodLabel) . '.csv"');

            $output = fopen('php://output', 'w');

            // Header Banner matching OWWA Template
            writeCsvRow($output, ['Overseas Workers Welfare Administration']);
            writeCsvRow($output, ['REGION 1- PUBLIC ASSISTANCE AND COMPLAINTS DESK']);
            writeCsvRow($output, ['NUMBER OF SERVICES INQUIRED / OFFERED / AVAILED']);
            writeCsvRow($output, [$periodLabel]);
            writeCsvRow($output, []); // blank line

            // Column Headers
            writeCsvRow($output, ['PROGRAM', 'MALE', '', 'FEMALE', '', 'TOTAL SERVICES']);
            writeCsvRow($output, ['', 'Land-Based', 'Sea-Based', 'Land-Based', 'Sea-Based', '']);

            // Fetch catalog & aggregated data
            $catStmt = $pdo->query("SELECT id, category, service_name, sort_order FROM pacd_service_catalog WHERE is_active = 1 ORDER BY sort_order ASC, id ASC");
            $catalog = $catStmt->fetchAll();

            $aggStmt = $pdo->prepare("
                SELECT 
                    service_name,
                    service_category,
                    SUM(CASE WHEN gender = 'Male' AND ofw_category = 'Land-Based' THEN 1 ELSE 0 END) AS male_land,
                    SUM(CASE WHEN gender = 'Male' AND ofw_category = 'Sea-Based' THEN 1 ELSE 0 END) AS male_sea,
                    SUM(CASE WHEN gender = 'Female' AND ofw_category = 'Land-Based' THEN 1 ELSE 0 END) AS female_land,
                    SUM(CASE WHEN gender = 'Female' AND ofw_category = 'Sea-Based' THEN 1 ELSE 0 END) AS female_sea,
                    COUNT(*) AS total_services
                FROM pacd_client_services
                WHERE service_date BETWEEN ? AND ?
                GROUP BY service_name, service_category
            ");
            $aggStmt->execute([$dateFrom, $dateTo]);
            $aggRows = $aggStmt->fetchAll();

            $aggIndex = [];
            foreach ($aggRows as $ar) {
                $aggIndex[trim($ar['service_category']) . '|||' . trim($ar['service_name'])] = $ar;
            }

            $currentCat = '';
            $grand = ['ml' => 0, 'ms' => 0, 'fl' => 0, 'fs' => 0, 'tot' => 0];

            foreach ($catalog as $item) {
                if ($item['category'] !== $currentCat) {
                    $currentCat = $item['category'];
                    writeCsvRow($output, [$currentCat, '', '', '', '', '']);
                }

                $k = $currentCat . '|||' . $item['service_name'];
                $ml = (int)($aggIndex[$k]['male_land'] ?? 0);
                $ms = (int)($aggIndex[$k]['male_sea'] ?? 0);
                $fl = (int)($aggIndex[$k]['female_land'] ?? 0);
                $fs = (int)($aggIndex[$k]['female_sea'] ?? 0);
                $tot = $ml + $ms + $fl + $fs;

                $grand['ml'] += $ml;
                $grand['ms'] += $ms;
                $grand['fl'] += $fl;
                $grand['fs'] += $fs;
                $grand['tot'] += $tot;

                writeCsvRow($output, [
                    $item['service_name'],
                    $ml ?: '',
                    $ms ?: '',
                    $fl ?: '',
                    $fs ?: '',
                    $tot ?: ''
                ]);
            }

            writeCsvRow($output, []);
            writeCsvRow($output, [
                'TOTAL SERVICES',
                $grand['ml'],
                $grand['ms'],
                $grand['fl'],
                $grand['fs'],
                $grand['tot']
            ]);

            writeCsvRow($output, []);
            writeCsvRow($output, ['Prepared by : Duty Officers']);

            fclose($output);
            exit;

        // ==========================================
        // 5f. SETTINGS: GET & SAVE GSHEET CONFIG
        // ==========================================
        case 'get_settings':
            $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
            $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            $rows['service_account_email'] = class_exists('GoogleSheetsApi') ? GoogleSheetsApi::getClientEmail() : '';
            $rows['service_account_ready'] = class_exists('GoogleSheetsApi') && GoogleSheetsApi::isConfigured();
            echo json_encode(['success' => true, 'settings' => $rows]);
            break;

        case 'save_settings':
            $sheetId = trim(input('gsheet_id'));

            if (!empty($sheetId)) {
                $stmt = $pdo->prepare("
                    INSERT INTO settings (setting_key, setting_value, updated_at) 
                    VALUES ('gsheet_id', ?, NOW()) 
                    ON CONFLICT (setting_key) DO UPDATE SET setting_value = EXCLUDED.setting_value, updated_at = NOW()
                ");
                $stmt->execute([$sheetId]);
            }

            echo json_encode(['success' => true, 'message' => 'Google Sheet ID saved successfully.']);
            break;

        // ==========================================
        // 5g. SYNC CURRENT REPORT DIRECTLY TO GOOGLE SHEET (OHRIS GSYNC)
        // ==========================================
        case 'sync_to_gsheet':
            $sheetStmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'gsheet_id'");
            $sheetId = $sheetStmt ? $sheetStmt->fetchColumn() : '1V3K0RgFG9N-JRrcmwRMy5eLXGaTvw4Cizfj9jH2iLow';
            if (empty($sheetId)) {
                $sheetId = '1V3K0RgFG9N-JRrcmwRMy5eLXGaTvw4Cizfj9jH2iLow';
            }

            $periodType = input('period_type', 'monthly');
            $dateVal = input('date_value', date('Y-m'));
            $yearVal = input('year_value', date('Y'));
            $periodNum = input('period_num', '');

            // Get report payload
            $range = getPeriodDateRange($periodType, $dateVal, $yearVal, $periodNum);

            // Fetch report data
            $aggStmt = $pdo->prepare("
                SELECT 
                    service_name,
                    service_category,
                    SUM(CASE WHEN gender = 'Male' AND ofw_category = 'Land-Based' THEN 1 ELSE 0 END) AS male_land,
                    SUM(CASE WHEN gender = 'Male' AND ofw_category = 'Sea-Based' THEN 1 ELSE 0 END) AS male_sea,
                    SUM(CASE WHEN gender = 'Female' AND ofw_category = 'Land-Based' THEN 1 ELSE 0 END) AS female_land,
                    SUM(CASE WHEN gender = 'Female' AND ofw_category = 'Sea-Based' THEN 1 ELSE 0 END) AS female_sea,
                    COUNT(*) AS total_services
                FROM pacd_client_services
                WHERE service_date BETWEEN ? AND ?
                GROUP BY service_name, service_category
            ");
            $aggStmt->execute([$range['from'], $range['to']]);
            $aggRows = $aggStmt->fetchAll();

            if (!class_exists('GoogleSheetsApi') || !GoogleSheetsApi::isConfigured()) {
                echo json_encode([
                    'success' => false,
                    'message' => 'OHRIS Service Account credentials not found. Please verify config/google-service-account.json.'
                ]);
                break;
            }

            // Query duty officers active in this period
            $offStmt = $pdo->prepare("SELECT DISTINCT duty_officer FROM pacd_client_services WHERE service_date BETWEEN ? AND ? AND duty_officer IS NOT NULL AND duty_officer != ''");
            $offStmt->execute([$range['from'], $range['to']]);
            $dutyOfficers = $offStmt->fetchAll(PDO::FETCH_COLUMN);

            $success = GoogleSheetsApi::syncMatrix($sheetId, $aggRows, $range['label'], $dutyOfficers);

            echo json_encode([
                'success' => $success,
                'message' => $success 
                    ? "✓ Successfully synced matrix to Google Sheet (Sheet2) via OHRIS GSync Reader!" 
                    : 'Sync failed. Please ensure the Google Sheet is shared with ohris-system-gsync@smis-gform-sync.iam.gserviceaccount.com as Editor.'
            ]);
            break;

        // ==========================================
        // 5h. SET DUTY OFFICER FOR COUNTER
        // ==========================================
        case 'set_duty_officer':
            $counterId = (int)input('counter_id');
            $officerName = trim(input('duty_officer'));
            if ($counterId > 0 && !empty($officerName)) {
                $stmt = $pdo->prepare("UPDATE counters SET duty_officer = ? WHERE id = ?");
                $stmt->execute([$officerName, $counterId]);
                try {
                    $insDo = $pdo->prepare("INSERT INTO duty_officers (name) VALUES (?) ON CONFLICT (name) DO NOTHING");
                    $insDo->execute([$officerName]);
                    @unlink(sys_get_temp_dir() . '/qms_duty_officers.json');
                } catch (Exception $e) {}
                echo json_encode(['success' => true, 'duty_officer' => $officerName]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Duty Officer name cannot be blank.']);
            }
            break;

        // ==========================================
        // 5i. GET DUTY OFFICERS CATALOG & ACTIVE ASSIGNMENTS
        // ==========================================
        case 'get_duty_officers':
            $officers = [];
            try {
                $officers = $pdo->query("SELECT id, name, designation FROM duty_officers WHERE is_active = 1 ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
            } catch (Exception $e) {}

            $counters = [];
            try {
                $counters = $pdo->query("SELECT id, name, duty_officer FROM counters ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
            } catch (Exception $e) {}

            $payload = json_encode([
                'success' => true,
                'officers' => $officers,
                'counters' => $counters
            ]);
            qms_poll_cache_store($pollCacheKey, $payload);
            echo $payload;
            break;

        // ==========================================
        // 6. STAFF: CANCEL / NO-SHOW
        // ==========================================
        case 'cancel':
            $counterId = (int)input('counter_id');

            $stmt = $pdo->prepare("
                UPDATE queues 
                SET status = 'cancelled', completed_at = NOW() 
                WHERE counter_id = ? AND status = 'serving'
            ");
            $stmt->execute([$counterId]);

            $cntStmt = $pdo->prepare("UPDATE counters SET current_queue_id = NULL, updated_at = NOW() WHERE id = ?");
            $cntStmt->execute([$counterId]);

            echo json_encode(['success' => true, 'message' => 'Marked as No-Show / Cancelled.']);
            break;

        // ==========================================
        // 7. STAFF: GET COUNTER STATE (POLLING)
        // ==========================================
        case 'get_staff_state':
            $counterId = (int)input('counter_id');
            $today = date('Y-m-d');
            $lane = getCounterServiceType($counterId);

            // Fetch counter duty officer + current serving ticket in a single query
            $curStmt = $pdo->prepare("
                SELECT c.duty_officer AS counter_duty_officer, q.*
                FROM counters c
                LEFT JOIN queues q ON q.counter_id = c.id AND q.status = 'serving'
                WHERE c.id = ?
                LIMIT 1
            ");
            $curStmt->execute([$counterId]);
            $curRow = $curStmt->fetch(PDO::FETCH_ASSOC);
            $counterOfficer = $curRow['counter_duty_officer'] ?? '';
            $current = ($curRow && !empty($curRow['id'])) ? $curRow : null;
            if ($current) {
                unset($current['counter_duty_officer']);
            }

            // Ordered waiting list strictly for THIS counter's lane using 2 Priority : 1 Regular
            $orderedWaiting = getLaneCallOrder($pdo, $lane);
            $totalWaiting = count($orderedWaiting);
            $nextList = array_slice($orderedWaiting, 0, 8);

            // Total served today & average service duration in a single query
            $srvStmt = $pdo->prepare("
                SELECT
                    COUNT(*) AS served_today,
                    AVG(CASE WHEN called_at IS NOT NULL AND completed_at IS NOT NULL THEN EXTRACT(EPOCH FROM (completed_at - called_at)) ELSE NULL END) AS avg_seconds
                FROM queues
                WHERE queue_date = ? AND counter_id = ? AND status = 'completed'
            ");
            $srvStmt->execute([$today, $counterId]);
            $srvRow = $srvStmt->fetch(PDO::FETCH_ASSOC);
            $servedToday = (int)($srvRow['served_today'] ?? 0);
            $avgSecs = (float)($srvRow['avg_seconds'] ?? 0);

            $payload = json_encode([
                'success' => true,
                'counter_id' => $counterId,
                'lane' => $lane,
                'duty_officer' => $counterOfficer,
                'current' => $current ?: null,
                'total_waiting' => $totalWaiting,
                'next_list' => $nextList,
                'served_today' => $servedToday,
                'avg_service_mins' => $avgSecs ? round($avgSecs / 60, 1) : 0
            ]);
            qms_poll_cache_store($pollCacheKey, $payload);
            echo $payload;
            break;

        // ==========================================
        // 8. AUDIT & REPORTS: GET SUMMARY & LOGS
        // ==========================================
        case 'get_audit_reports':
            $dateFrom = input('date_from', date('Y-m-d'));
            $dateTo = input('date_to', date('Y-m-d'));
            $filterCounter = input('counter_id', '');
            $filterStatus = input('status', '');

            // Summary Stats Query
            $summarySql = "
                SELECT 
                    COUNT(*) as total_queued,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as total_completed,
                    SUM(CASE WHEN status = 'completed' AND counter_id = 1 THEN 1 ELSE 0 END) as counter1_completed,
                    SUM(CASE WHEN status = 'completed' AND counter_id = 2 THEN 1 ELSE 0 END) as counter2_completed,
                    SUM(CASE WHEN status = 'completed' AND counter_id = 3 THEN 1 ELSE 0 END) as counter3_completed,
                    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as total_cancelled,
                    SUM(CASE WHEN status = 'waiting' THEN 1 ELSE 0 END) as total_waiting,
                    AVG(CASE WHEN called_at IS NOT NULL THEN EXTRACT(EPOCH FROM (called_at - created_at)) ELSE NULL END) as avg_wait_seconds,
                    AVG(CASE WHEN status = 'completed' AND called_at IS NOT NULL AND completed_at IS NOT NULL 
                             THEN EXTRACT(EPOCH FROM (completed_at - called_at)) ELSE NULL END) as avg_serve_seconds
                FROM queues
                WHERE queue_date BETWEEN ? AND ?
            ";
            $sumStmt = $pdo->prepare($summarySql);
            $sumStmt->execute([$dateFrom, $dateTo]);
            $stats = $sumStmt->fetch();

            // Logs Query
            $logSql = "SELECT * FROM queues WHERE queue_date BETWEEN ? AND ?";
            $params = [$dateFrom, $dateTo];

            if (!empty($filterCounter)) {
                $logSql .= " AND counter_id = ?";
                $params[] = (int)$filterCounter;
            }
            if (!empty($filterStatus)) {
                $logSql .= " AND status = ?";
                $params[] = $filterStatus;
            }
            $logSql .= " ORDER BY id DESC";

            $logStmt = $pdo->prepare($logSql);
            $logStmt->execute($params);
            $logs = $logStmt->fetchAll();

            // Format calculation helper
            $formattedLogs = array_map(function($row) {
                $waitTime = null;
                $serveTime = null;

                if (!empty($row['called_at']) && !empty($row['created_at'])) {
                    $secs = strtotime($row['called_at']) - strtotime($row['created_at']);
                    $waitTime = ($secs >= 0) ? floor($secs / 60) . 'm ' . ($secs % 60) . 's' : '0m';
                }

                if (!empty($row['completed_at']) && !empty($row['called_at'])) {
                    $sSecs = strtotime($row['completed_at']) - strtotime($row['called_at']);
                    $serveTime = ($sSecs >= 0) ? floor($sSecs / 60) . 'm ' . ($sSecs % 60) . 's' : '0m';
                }

                return [
                    'id' => $row['id'],
                    'ticket_num' => $row['ticket_num'],
                    'queue_date' => $row['queue_date'],
                    'first_name' => $row['first_name'],
                    'counter_id' => $row['counter_id'] ? ($row['counter_id'] == 3 ? 'Cash Counter' : 'Counter ' . $row['counter_id']) : '—',
                    'service_type' => $row['service_type'] ?? 'PA',
                    'is_priority' => (int)($row['is_priority'] ?? 0),
                    'priority_type' => $row['priority_type'] ?? null,
                    'priority_note' => $row['priority_note'] ?? null,
                    'companion_count' => (int)($row['companion_count'] ?? 0),
                    'status' => $row['status'],
                    'called_count' => $row['called_count'],
                    'created_time' => date('h:i A', strtotime($row['created_at'])),
                    'called_time' => $row['called_at'] ? date('h:i A', strtotime($row['called_at'])) : '—',
                    'completed_time' => $row['completed_at'] ? date('h:i A', strtotime($row['completed_at'])) : '—',
                    'wait_duration' => $waitTime ?: '—',
                    'serve_duration' => $serveTime ?: '—'
                ];
            }, $logs);

            $payload = json_encode([
                'success' => true,
                'stats' => [
                    'total_queued' => (int)($stats['total_queued'] ?? 0),
                    'total_completed' => (int)($stats['total_completed'] ?? 0),
                    'counter1_completed' => (int)($stats['counter1_completed'] ?? 0),
                    'counter2_completed' => (int)($stats['counter2_completed'] ?? 0),
                    'counter3_completed' => (int)($stats['counter3_completed'] ?? 0),
                    'total_cancelled' => (int)($stats['total_cancelled'] ?? 0),
                    'total_waiting' => (int)($stats['total_waiting'] ?? 0),
                    'avg_wait_mins' => $stats['avg_wait_seconds'] ? round($stats['avg_wait_seconds'] / 60, 1) : 0,
                    'avg_serve_mins' => $stats['avg_serve_seconds'] ? round($stats['avg_serve_seconds'] / 60, 1) : 0
                ],
                'logs' => $formattedLogs
            ]);
            qms_poll_cache_store($pollCacheKey, $payload);
            echo $payload;
            break;

        // ==========================================
        // 9. AUDIT: EXPORT TO CSV
        // ==========================================
        case 'export_csv':
            ini_set('display_errors', '0');
            error_reporting(0);

            $dateFrom = input('date_from', date('Y-m-d'));
            $dateTo = input('date_to', date('Y-m-d'));
            $filterCounter = input('counter_id', '');
            $filterStatus = input('status', '');

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="QMS_Audit_' . $dateFrom . '_to_' . $dateTo . '.csv"');

            $output = fopen('php://output', 'w');
            writeCsvRow($output, [
                'Log ID', 'Date', 'Ticket #', 'Client First Name', 'Counter', 'Companions',
                'Status', 'Times Called', 'Issued Time', 'Called Time', 'Completed Time', 
                'Wait Duration (mins)', 'Service Duration (mins)'
            ]);

            $sql = "SELECT * FROM queues WHERE queue_date BETWEEN ? AND ?";
            $params = [$dateFrom, $dateTo];
            if (!empty($filterCounter)) {
                $sql .= " AND counter_id = ?";
                $params[] = (int)$filterCounter;
            }
            if (!empty($filterStatus)) {
                $sql .= " AND status = ?";
                $params[] = $filterStatus;
            }
            $sql .= " ORDER BY id ASC";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            while ($row = $stmt->fetch()) {
                $waitMins = '';
                $serveMins = '';
                if (!empty($row['called_at']) && !empty($row['created_at'])) {
                    $waitMins = round((strtotime($row['called_at']) - strtotime($row['created_at'])) / 60, 1);
                }
                if (!empty($row['completed_at']) && !empty($row['called_at'])) {
                    $serveMins = round((strtotime($row['completed_at']) - strtotime($row['called_at'])) / 60, 1);
                }

                writeCsvRow($output, [
                    $row['id'],
                    $row['queue_date'],
                    str_pad($row['ticket_num'], 3, '0', STR_PAD_LEFT),
                    $row['first_name'],
                    $row['counter_id'] ? ($row['counter_id'] == 3 ? 'Cash Counter' : 'Counter ' . $row['counter_id']) : 'N/A',
                    (int)($row['companion_count'] ?? 0),
                    strtoupper($row['status']),
                    $row['called_count'],
                    $row['created_at'],
                    $row['called_at'] ?: '',
                    $row['completed_at'] ?: '',
                    $waitMins,
                    $serveMins
                ]);
            }

            fclose($output);
            exit;

        // ==========================================
        // ADMIN AUTHENTICATION & MAINTENANCE ACTIONS
        // ==========================================
        case 'admin_status':
            $adminCount = (int)$pdo->query("SELECT COUNT(*) FROM admin_users")->fetchColumn();
            $isLoggedIn = !empty($_SESSION['admin_logged_in']);
            echo json_encode([
                'success' => true,
                'has_admin' => $adminCount > 0,
                'logged_in' => $isLoggedIn,
                'admin_user' => $_SESSION['admin_user'] ?? null,
                'admin_name' => $_SESSION['admin_name'] ?? null
            ]);
            break;

        case 'admin_register':
            $adminCount = (int)$pdo->query("SELECT COUNT(*) FROM admin_users")->fetchColumn();
            if ($adminCount > 0 && empty($_SESSION['admin_logged_in'])) {
                echo json_encode(['success' => false, 'message' => 'An administrator account already exists. Please log in.']);
                break;
            }

            $username = trim(input('username'));
            $fullName = trim(input('full_name'));
            $password = trim(input('password'));

            if (strlen($username) < 3) {
                echo json_encode(['success' => false, 'message' => 'Username must be at least 3 characters.']);
                break;
            }
            if (empty($fullName)) {
                echo json_encode(['success' => false, 'message' => 'Full name is required.']);
                break;
            }
            if (strlen($password) < 6) {
                echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters.']);
                break;
            }

            // Check if username taken
            $chk = $pdo->prepare("SELECT id FROM admin_users WHERE username = ?");
            $chk->execute([$username]);
            if ($chk->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Username is already taken.']);
                break;
            }

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $pdo->prepare("INSERT INTO admin_users (username, password_hash, full_name, created_at, last_login) VALUES (?, ?, ?, NOW(), NOW()) RETURNING id");
            $ins->execute([$username, $hash, $fullName]);
            $newId = (int)$ins->fetchColumn();

            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $newId;
            $_SESSION['admin_user'] = $username;
            $_SESSION['admin_name'] = $fullName;

            echo json_encode([
                'success' => true,
                'message' => 'Administrator account successfully registered and signed in!',
                'admin_name' => $fullName
            ]);
            break;

        case 'admin_login':
            // Slow down password guessing: after 5 wrong tries wait 60 seconds.
            $lockUntil = (int)($_SESSION['admin_login_lock'] ?? 0);
            if ($lockUntil > time()) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Too many failed attempts. Please wait ' . ($lockUntil - time()) . ' seconds and try again.'
                ]);
                break;
            }

            $username = trim(input('username'));
            $password = trim(input('password'));

            if (empty($username) || empty($password)) {
                echo json_encode(['success' => false, 'message' => 'Username and password are required.']);
                break;
            }

            $stmt = $pdo->prepare("SELECT id, username, password_hash, full_name FROM admin_users WHERE username = ? LIMIT 1");
            $stmt->execute([$username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password_hash'])) {
                $upd = $pdo->prepare("UPDATE admin_users SET last_login = NOW() WHERE id = ?");
                $upd->execute([$user['id']]);

                unset($_SESSION['admin_login_fails'], $_SESSION['admin_login_lock']);
                session_regenerate_id(true);
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = $user['id'];
                $_SESSION['admin_user'] = $user['username'];
                $_SESSION['admin_name'] = $user['full_name'];

                echo json_encode([
                    'success' => true,
                    'message' => 'Login successful. Welcome back, ' . htmlspecialchars($user['full_name']) . '!',
                    'admin_name' => $user['full_name']
                ]);
            } else {
                $fails = (int)($_SESSION['admin_login_fails'] ?? 0) + 1;
                if ($fails >= 5) {
                    $_SESSION['admin_login_lock'] = time() + 60;
                    $fails = 0;
                }
                $_SESSION['admin_login_fails'] = $fails;
                usleep(300000);
                echo json_encode(['success' => false, 'message' => 'Invalid username or password.']);
            }
            break;

        case 'admin_logout':
            unset($_SESSION['admin_logged_in'], $_SESSION['admin_id'], $_SESSION['admin_user'], $_SESSION['admin_name']);
            session_destroy();
            echo json_encode(['success' => true, 'message' => 'Logged out successfully.']);
            break;

        case 'admin_get_system_stats':
            if (empty($_SESSION['admin_logged_in'])) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in as administrator.']);
                break;
            }

            $today = date('Y-m-d');
            $ticketsToday = (int)$pdo->query("SELECT COUNT(*) FROM queues WHERE queue_date = '$today'")->fetchColumn();
            $waitingToday = (int)$pdo->query("SELECT COUNT(*) FROM queues WHERE queue_date = '$today' AND status = 'waiting'")->fetchColumn();
            $servedToday = (int)$pdo->query("SELECT COUNT(*) FROM queues WHERE queue_date = '$today' AND status = 'completed'")->fetchColumn();
            $servicesToday = (int)$pdo->query("SELECT COUNT(*) FROM pacd_client_services WHERE service_date = '$today'")->fetchColumn();

            $allTimeTickets = (int)$pdo->query("SELECT COUNT(*) FROM queues")->fetchColumn();
            $allTimeServices = (int)$pdo->query("SELECT COUNT(*) FROM pacd_client_services")->fetchColumn();

            $counters = $pdo->query("SELECT id, name, duty_officer, current_queue_id FROM counters ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
            $admins = $pdo->query("SELECT id, username, full_name, created_at, last_login FROM admin_users ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
            $autoSettings = $pdo->query("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('auto_reset_enabled', 'auto_reset_time', 'last_auto_reset_date', 'last_auto_reset_time')")->fetchAll(PDO::FETCH_KEY_PAIR);

            echo json_encode([
                'success' => true,
                'stats' => [
                    'tickets_today' => $ticketsToday,
                    'waiting_today' => $waitingToday,
                    'served_today' => $servedToday,
                    'services_today' => $servicesToday,
                    'all_time_tickets' => $allTimeTickets,
                    'all_time_services' => $allTimeServices,
                    'counters' => $counters,
                    'admins' => $admins,
                    'auto_reset' => [
                        'enabled' => ($autoSettings['auto_reset_enabled'] ?? '1') === '1',
                        'time' => $autoSettings['auto_reset_time'] ?? '08:00',
                        'last_date' => $autoSettings['last_auto_reset_date'] ?? '',
                        'last_time' => $autoSettings['last_auto_reset_time'] ?? ''
                    ],
                    'current_admin' => [
                        'username' => $_SESSION['admin_user'] ?? '',
                        'full_name' => $_SESSION['admin_name'] ?? ''
                    ]
                ]
            ]);
            break;

        case 'admin_reset_today':
            if (empty($_SESSION['admin_logged_in'])) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in as administrator.']);
                break;
            }

            $today = date('Y-m-d');
            $pdo->beginTransaction();

            // Delete services and queues for today
            $pdo->exec("DELETE FROM pacd_client_services WHERE service_date = '$today'");
            $pdo->exec("DELETE FROM queues WHERE queue_date = '$today'");
            $pdo->exec("UPDATE counters SET current_queue_id = NULL");
            
            // Broadcast event to notify open screens
            $ev = $pdo->prepare("INSERT INTO system_events (counter_id, ticket_num, first_name, event_type, created_at) VALUES (0, 0, 'SYSTEM_RESET', 'reset', NOW())");
            $ev->execute();

            $pdo->commit();

            echo json_encode([
                'success' => true,
                'message' => 'Today\'s active queue and service logs have been reset. Queuing will start at Ticket #1 today.'
            ]);
            break;

        case 'admin_clear_test_data':
            if (empty($_SESSION['admin_logged_in'])) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in as administrator.']);
                break;
            }

            $pdo->beginTransaction();
            // Delete sample dummy duty officers
            $pdo->exec("DELETE FROM pacd_client_services WHERE duty_officer IN ('Officer Ana', 'Officer Ben')");
            // Also clean up dummy test queues associated with them
            $pdo->exec("DELETE FROM queues WHERE id IN (10, 11, 12, 13) OR full_name IN ('ROBERTO DELA CRUZ', 'KATHERINE BERNARDO')");
            $pdo->commit();

            echo json_encode([
                'success' => true,
                'message' => 'Sample test data (Officer Ana, Officer Ben, and test queues) have been completely removed!'
            ]);
            break;

        case 'admin_wipe_all_data':
            if (empty($_SESSION['admin_logged_in'])) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in as administrator.']);
                break;
            }

            $password = trim(input('password'));
            if (empty($password)) {
                echo json_encode(['success' => false, 'message' => 'Admin password confirmation is required for Factory Reset.']);
                break;
            }

            // Verify password against current admin
            $adminId = $_SESSION['admin_id'] ?? 0;
            $chk = $pdo->prepare("SELECT password_hash FROM admin_users WHERE id = ?");
            $chk->execute([$adminId]);
            $hash = $chk->fetchColumn();

            if (!$hash || !password_verify($password, $hash)) {
                echo json_encode(['success' => false, 'message' => 'Incorrect password! Factory reset aborted.']);
                break;
            }

            $pdo->beginTransaction();
            $pdo->exec("DELETE FROM pacd_client_services");
            $pdo->exec("ALTER SEQUENCE pacd_client_services_id_seq RESTART WITH 1");
            $pdo->exec("DELETE FROM queues");
            $pdo->exec("ALTER SEQUENCE queues_id_seq RESTART WITH 1");
            $pdo->exec("UPDATE counters SET current_queue_id = NULL, duty_officer = NULL");
            $pdo->exec("DELETE FROM system_events");
            $pdo->exec("INSERT INTO system_events (counter_id, ticket_num, first_name, event_type, created_at) VALUES (0, 0, 'FACTORY_WIPE', 'reset', NOW())");
            $pdo->commit();

            echo json_encode([
                'success' => true,
                'message' => 'FACTORY RESET COMPLETE: All queue tickets and client assistance transactions have been wiped. Ticket numbering will start cleanly at Ticket #1.'
            ]);
            break;

        case 'admin_reset_duty_officers':
            if (empty($_SESSION['admin_logged_in'])) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in as administrator.']);
                break;
            }

            $pdo->exec("UPDATE counters SET duty_officer = NULL");
            echo json_encode([
                'success' => true,
                'message' => 'Duty officers on Counter 1, Counter 2, and Cash Counter have been cleared. Staff will be prompted to check in their name when entering station.'
            ]);
            break;

        case 'admin_set_duty_officer':
            if (empty($_SESSION['admin_logged_in'])) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in as administrator.']);
                break;
            }
            $counterId = (int)input('counter_id');
            $officerName = trim(input('duty_officer'));
            if ($counterId > 0) {
                $stmt = $pdo->prepare("UPDATE counters SET duty_officer = ? WHERE id = ?");
                $stmt->execute([!empty($officerName) ? $officerName : null, $counterId]);
                if (!empty($officerName)) {
                    try {
                        $ins = $pdo->prepare("INSERT INTO duty_officers (name) VALUES (?) ON CONFLICT (name) DO NOTHING");
                        $ins->execute([$officerName]);
                        @unlink(sys_get_temp_dir() . '/qms_duty_officers.json');
                    } catch (Exception $e) {}
                }
                echo json_encode(['success' => true, 'message' => "Station duty officer updated successfully."]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid counter ID.']);
            }
            break;

        case 'admin_trigger_8am_reset':
            if (empty($_SESSION['admin_logged_in'])) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in as administrator.']);
                break;
            }

            execute8amDailyReset($pdo, true);
            echo json_encode([
                'success' => true,
                'message' => 'Daily 8:00 AM Reset executed successfully! All queues, active counter stations, and duty officers have been reset.'
            ]);
            break;

        case 'admin_save_auto_reset_settings':
            if (empty($_SESSION['admin_logged_in'])) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in as administrator.']);
                break;
            }

            $enabled = input('auto_reset_enabled') === '1' ? '1' : '0';
            $resetTime = input('auto_reset_time', '08:00');

            $upsert = $pdo->prepare("INSERT INTO settings (setting_key, setting_value, updated_at) VALUES (?, ?, NOW()) ON CONFLICT (setting_key) DO UPDATE SET setting_value = EXCLUDED.setting_value, updated_at = NOW()");
            $upsert->execute(['auto_reset_enabled', $enabled]);
            $upsert->execute(['auto_reset_time', $resetTime]);

            echo json_encode([
                'success' => true,
                'message' => 'Auto-reset configuration updated successfully.'
            ]);
            break;

        // ==========================================
        // BACKUP & RESTORE (Admin Panel)
        // ==========================================
        case 'admin_backup_download':
            if (empty($_SESSION['admin_logged_in'])) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in as administrator.']);
                break;
            }

            // Tables captured by a backup. Administrator logins are intentionally excluded
            // so a downloaded backup never contains password hashes.
            $backupTables = ['queues', 'pacd_client_services', 'pacd_service_catalog', 'settings', 'counters', 'system_events', 'duty_officers'];

            $payload = [
                'format'     => 'owwa_qms_backup',
                'version'    => 1,
                'database'   => 'qms_db',
                'generated_at' => date('Y-m-d H:i:s'),
                'generated_by' => $_SESSION['admin_user'] ?? 'admin',
                'row_counts' => [],
                'tables'     => []
            ];

            foreach ($backupTables as $tbl) {
                $rows = $pdo->query("SELECT * FROM \"$tbl\"")->fetchAll(PDO::FETCH_ASSOC);
                $payload['tables'][$tbl] = $rows;
                $payload['row_counts'][$tbl] = count($rows);
            }

            $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($json === false) {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Could not encode the backup file: ' . json_last_error_msg()]);
                break;
            }

            $filename = 'qms_backup_' . date('Ymd_His') . '.json';
            $body = $json;
            if (function_exists('gzencode')) {
                $gz = gzencode($json, 9);
                if ($gz !== false) {
                    $body = $gz;
                    $filename .= '.gz';
                }
            }

            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($body));
            header('Cache-Control: no-store, no-cache, must-revalidate');
            header('Pragma: no-cache');
            echo $body;
            exit;

        case 'admin_restore_backup':
            if (empty($_SESSION['admin_logged_in'])) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in as administrator.']);
                break;
            }

            $password = trim(input('password'));
            if (empty($password)) {
                echo json_encode(['success' => false, 'message' => 'Admin password confirmation is required to restore a backup.']);
                break;
            }

            $adminId = $_SESSION['admin_id'] ?? 0;
            $chk = $pdo->prepare("SELECT password_hash FROM admin_users WHERE id = ?");
            $chk->execute([$adminId]);
            $hash = $chk->fetchColumn();
            if (!$hash || !password_verify($password, $hash)) {
                echo json_encode(['success' => false, 'message' => 'Incorrect password! Restore aborted.']);
                break;
            }

            if (!isset($_FILES['backup_file'])) {
                echo json_encode(['success' => false, 'message' => 'Please choose a backup file to restore.']);
                break;
            }

            $upload = $_FILES['backup_file'];
            if (!empty($upload['error'])) {
                $errMessages = [
                    UPLOAD_ERR_INI_SIZE   => 'The backup file is larger than the server upload limit. Raise upload_max_filesize / post_max_size in php.ini, or restore a smaller backup.',
                    UPLOAD_ERR_FORM_SIZE  => 'The backup file is larger than the form upload limit.',
                    UPLOAD_ERR_PARTIAL    => 'The backup file was only partially uploaded. Please try again.',
                    UPLOAD_ERR_NO_FILE    => 'Please choose a backup file to restore.',
                    UPLOAD_ERR_NO_TMP_DIR => 'The server has no temporary folder for uploads.',
                    UPLOAD_ERR_CANT_WRITE => 'The server could not write the uploaded file to disk.',
                ];
                echo json_encode(['success' => false, 'message' => $errMessages[$upload['error']] ?? 'The backup file could not be uploaded (error code ' . (int)$upload['error'] . ').']);
                break;
            }

            if (!is_uploaded_file($upload['tmp_name'])) {
                echo json_encode(['success' => false, 'message' => 'Invalid backup upload.']);
                break;
            }

            $raw = file_get_contents($upload['tmp_name']);
            if ($raw === false || $raw === '') {
                echo json_encode(['success' => false, 'message' => 'The backup file is empty.']);
                break;
            }

            // Transparently accept gzip-compressed backups (.json.gz)
            if (strlen($raw) > 2 && substr($raw, 0, 2) === "\x1f\x8b") {
                if (!function_exists('gzdecode')) {
                    echo json_encode(['success' => false, 'message' => 'This server cannot decompress .gz backups. Please restore an uncompressed .json backup instead.']);
                    break;
                }
                $inflated = @gzdecode($raw);
                if ($inflated === false) {
                    echo json_encode(['success' => false, 'message' => 'The compressed backup file appears to be corrupted.']);
                    break;
                }
                $raw = $inflated;
            }

            $data = json_decode($raw, true);
            if (!is_array($data)) {
                echo json_encode(['success' => false, 'message' => 'This file is not a valid QMS backup (unreadable JSON).']);
                break;
            }
            if (($data['format'] ?? '') !== 'owwa_qms_backup') {
                echo json_encode(['success' => false, 'message' => 'This file is not an OWWA QMS backup file.']);
                break;
            }
            if (!isset($data['tables']) || !is_array($data['tables']) || empty($data['tables'])) {
                echo json_encode(['success' => false, 'message' => 'This backup file contains no data tables.']);
                break;
            }

            $restoreTables = ['queues', 'pacd_client_services', 'pacd_service_catalog', 'settings', 'counters', 'system_events', 'duty_officers'];
            foreach ($data['tables'] as $tbl => $rows) {
                if (!in_array($tbl, $restoreTables, true)) {
                    echo json_encode(['success' => false, 'message' => 'Backup contains an unexpected table ("' . $tbl . '"). Restore aborted.']);
                    break 2;
                }
                if (!is_array($rows)) {
                    echo json_encode(['success' => false, 'message' => 'Backup table "' . $tbl . '" is malformed. Restore aborted.']);
                    break 2;
                }
                foreach ($rows as $row) {
                    if (!is_array($row)) {
                        echo json_encode(['success' => false, 'message' => 'Backup table "' . $tbl . '" contains an invalid row. Restore aborted.']);
                        break 3;
                    }
                }
            }

            $restored = [];
            $totalRows = 0;

            try {
                $pdo->beginTransaction();

                foreach ($restoreTables as $tbl) {
                    if (!array_key_exists($tbl, $data['tables'])) {
                        continue;
                    }

                    $rows = $data['tables'][$tbl];

                    // Only columns that really exist on this server are restored
                    $colStmt = $pdo->prepare("SELECT column_name FROM information_schema.columns WHERE table_schema = 'public' AND table_name = ? ORDER BY ordinal_position");
                    $colStmt->execute([$tbl]);
                    $tableCols = $colStmt->fetchAll(PDO::FETCH_COLUMN);
                    $rowKeys = [];
                    foreach ($rows as $row) {
                        foreach (array_keys($row) as $k) {
                            $rowKeys[$k] = true;
                        }
                    }
                    $cols = [];
                    foreach ($tableCols as $col) {
                        if (isset($rowKeys[$col])) {
                            $cols[] = $col;
                        }
                    }

                    $pdo->exec("DELETE FROM \"$tbl\"");

                    if (!empty($rows)) {
                        if (empty($cols)) {
                            throw new Exception('Backup table "' . $tbl . '" does not match this database structure. Restore aborted.');
                        }

                        $colList = '"' . implode('", "', $cols) . '"';
                        $placeholders = '(' . implode(', ', array_fill(0, count($cols), '?')) . ')';

                        foreach (array_chunk($rows, 100) as $chunk) {
                            $values = [];
                            foreach ($chunk as $row) {
                                foreach ($cols as $col) {
                                    $val = $row[$col] ?? null;
                                    if (!is_scalar($val) && $val !== null) {
                                        $val = json_encode($val);
                                    }
                                    $values[] = $val;
                                }
                            }
                            $sql = "INSERT INTO \"$tbl\" ($colList) VALUES " . implode(', ', array_fill(0, count($chunk), $placeholders));
                            $ins = $pdo->prepare($sql);
                            $ins->execute($values);
                        }
                    }

                    $restored[$tbl] = count($rows);
                    $totalRows += count($rows);
                }

                $pdo->commit();
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                echo json_encode(['success' => false, 'message' => 'Restore failed and was rolled back: ' . $e->getMessage()]);
                break;
            }

            // Sync PostgreSQL serial sequences after restore
            foreach (array_keys($restored) as $tbl) {
                try {
                    $seqStmt = $pdo->prepare("SELECT pg_get_serial_sequence(?, 'id')");
                    $seqStmt->execute([$tbl]);
                    $seqName = $seqStmt->fetchColumn();
                    if ($seqName) {
                        $maxId = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) FROM \"$tbl\"")->fetchColumn();
                        if ($maxId > 0) {
                            $pdo->prepare("SELECT setval(?, ?, true)")->execute([$seqName, $maxId]);
                        } else {
                            $pdo->prepare("SELECT setval(?, 1, false)")->execute([$seqName]);
                        }
                    }
                } catch (Exception $e) {
                    // Non-fatal: numbering continues from the previous position
                }
            }

            $parts = [];
            foreach ($restored as $tbl => $count) {
                $parts[] = $tbl . ' (' . $count . ') ';
            }

            echo json_encode([
                'success' => true,
                'message' => 'Backup restored successfully — ' . $totalRows . ' rows reloaded: ' . rtrim(implode(', ', $parts)) . '. Administrator logins were left untouched.',
                'restored' => $restored
            ]);
            break;

        case 'noop':
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Action not recognized.']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

// Any state-changing request made the cached poll responses stale.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    foreach (glob(sys_get_temp_dir() . '/qms_poll_*.json') ?: [] as $cacheFile) {
        @unlink($cacheFile);
    }
}
