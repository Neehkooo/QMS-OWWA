<?php
// staff.php - OWWA PACD Staff Counter Dashboard (English Flat UI)
require_once __DIR__ . '/config/db.php';
date_default_timezone_set('Asia/Manila');
$today = date('Y-m-d');

$counterId = (int)($_GET['counter'] ?? 1);
if (!in_array($counterId, [1, 2, 3])) {
    $counterId = 1;
}

// Fetch current officer assigned to this counter if any
$cStmt = $pdo->prepare("SELECT duty_officer FROM counters WHERE id = ?");
$cStmt->execute([$counterId]);
$serverOfficerName = $cStmt->fetchColumn() ?: '';

// Fetch all duty officers for dropdown / datalist (cached 5 mins)
$officersList = [];
try {
    $doCacheFile = sys_get_temp_dir() . '/qms_duty_officers.json';
    if (is_file($doCacheFile) && (time() - filemtime($doCacheFile)) < 300) {
        $cachedDo = json_decode((string)file_get_contents($doCacheFile), true);
        if (is_array($cachedDo)) {
            $officersList = $cachedDo;
        }
    }
    if (empty($officersList)) {
        $officersList = $pdo->query("SELECT id, name, designation FROM duty_officers WHERE is_active = 1 ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
        @file_put_contents($doCacheFile, json_encode($officersList));
    }
} catch (Exception $e) {}

$counterThemes = [
    1 => [
        'name' => 'Counter 1',
        'badge_label' => '🔵 BLUE STATION',
        'badge_bg' => 'bg-blue-100 text-blue-900 border-blue-300',
        'banner_bg' => 'bg-[#0038A8]',
        'border_color' => 'border-[#0038A8]',
        'btn_bg' => 'bg-[#0038A8] hover:bg-blue-800 text-white',
        'station_label' => 'Blue Station',
    ],
    2 => [
        'name' => 'Counter 2',
        'badge_label' => '🔴 RED STATION',
        'badge_bg' => 'bg-red-100 text-red-900 border-red-300',
        'banner_bg' => 'bg-[#CE1126]',
        'border_color' => 'border-[#CE1126]',
        'btn_bg' => 'bg-[#CE1126] hover:bg-red-800 text-white',
        'station_label' => 'Red Station',
    ],
    3 => [
        'name' => 'Cash Counter',
        'badge_label' => '💵 CASHIER STATION',
        'badge_bg' => 'bg-emerald-100 text-emerald-900 border-emerald-300',
        'banner_bg' => 'bg-[#047857]',
        'border_color' => 'border-[#047857]',
        'btn_bg' => 'bg-[#047857] hover:bg-emerald-800 text-white',
        'station_label' => 'Cashier Station',
    ]
];
$counterTheme = $counterThemes[$counterId];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OWWA PACD <?= $counterTheme['name'] ?> • Staff Dashboard</title>
    <script src="assets/js/tailwind.min.js"></script>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen flex flex-col justify-between selection:bg-blue-600 selection:text-white">

    <!-- Top Tricolor Flag Stripe -->
    <div class="tricolor-stripe"></div>

    <!-- Official Flat Header -->
    <header class="bg-white border-b border-slate-200 px-6 py-3.5 flex items-center justify-between shadow-sm">
        <div class="flex items-center space-x-4">
            <a href="index.php" class="w-10 h-10 rounded-xl bg-slate-100 border border-slate-300 flex items-center justify-center text-slate-700 hover:bg-slate-200 font-bold transition">
                ←
            </a>
            <div class="flex items-center space-x-3">
                <img src="assets/images/owwa-logo.png" alt="OWWA Logo" class="h-11 w-auto object-contain">
                <div class="border-l-2 border-slate-200 pl-3">
                    <h1 class="text-base font-black text-slate-900 flex items-center gap-2">
                        OWWA PACD <?= $counterTheme['name'] ?> 
                        <span class="text-xs px-2.5 py-0.5 rounded-md border <?= $counterTheme['badge_bg'] ?> font-black">
                            <?= $counterTheme['badge_label'] ?>
                        </span>
                        <span class="text-[11px] px-2 py-0.5 rounded-md font-black <?= $counterId === 3 ? 'bg-emerald-700 text-white' : 'bg-blue-700 text-white' ?>">
                            <?= $counterId === 3 ? 'Cash Queue' : 'PA Queue' ?>
                        </span>
                    </h1>
                    <p class="text-xs text-slate-500 font-semibold">
                        <?= $counterId === 3 ? 'Cashier Collections &amp; Payment Verification Terminal' : 'Public Assistance &amp; Migrant\'s Brew Serving Terminal' ?>
                    </p>
                </div>
            </div>
        </div>

        <!-- Duty Officer, Station Switcher & Clock -->
        <div class="flex items-center flex-wrap gap-3">
            <!-- Duty Officer Name Badge -->
            <div class="flex items-center gap-2 bg-amber-50 border border-amber-300 rounded-xl px-3.5 py-1.5 text-xs shadow-2xs">
                <span class="text-amber-800 font-bold">👤 Duty Officer:</span>
                <span id="headerOfficerName" class="font-black text-slate-900 max-w-[150px] truncate">Not Logged In</span>
                <button onclick="promptDutyOfficerModal(true)" class="text-blue-700 hover:text-blue-900 underline font-black cursor-pointer text-[11px] ml-1">
                    Change
                </button>
            </div>

            <a href="psd_reports.php" class="text-xs px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 border border-emerald-300 text-emerald-800 font-bold transition flex items-center gap-1">
                <span>🏛️</span>
                <span>PSD Reports</span>
            </a>
            
            <!-- Station Switcher -->
            <div class="flex items-center gap-1 bg-slate-100 border border-slate-300 p-1 rounded-xl text-xs font-bold">
                <a href="staff.php?counter=1" class="px-2.5 py-1 rounded-lg transition <?= $counterId === 1 ? 'bg-blue-700 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900' ?>">Counter 1</a>
                <a href="staff.php?counter=2" class="px-2.5 py-1 rounded-lg transition <?= $counterId === 2 ? 'bg-red-600 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900' ?>">Counter 2</a>
                <a href="staff.php?counter=3" class="px-2.5 py-1 rounded-lg transition <?= $counterId === 3 ? 'bg-emerald-700 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900' ?>">Cash Counter</a>
            </div>
            <div id="liveClock" class="font-mono text-sm text-slate-800 font-black bg-slate-50 px-3.5 py-1.5 rounded-xl border border-slate-300">
                --:--:--
            </div>
        </div>
    </header>

    <!-- Main Workspace (Flat Light UI) -->
    <main class="max-w-6xl mx-auto px-6 py-8 w-full my-auto grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
        
        <!-- Left: Now Serving Hero Card & Actions (2 cols) -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Active Client Display Card (Flat White with colored border) -->
            <div id="activeServingCard" class="flat-card rounded-2xl overflow-hidden border-2 <?= $counterTheme['border_color'] ?>">
                
                <!-- Card Header -->
                <div class="<?= $counterTheme['banner_bg'] ?> text-white px-6 py-3 flex items-center justify-between">
                    <span class="text-xs font-black uppercase tracking-wider">Currently Serving at PACD</span>
                    <span id="callCountBadge" class="text-xs px-2.5 py-0.5 rounded bg-white text-slate-900 font-black hidden">
                        Called 1x
                    </span>
                </div>

                <div class="p-8">
                    <!-- Empty State (When idle) -->
                    <div id="idleState" class="py-10 text-center">
                        <div class="w-16 h-16 mx-auto rounded-2xl bg-slate-100 border border-slate-300 flex items-center justify-center text-3xl mb-3 text-slate-400">
                            ☕
                        </div>
                        <h3 class="text-2xl font-black text-slate-800">Station Currently Idle</h3>
                        <p class="text-slate-500 text-sm mt-1 max-w-sm mx-auto">
                            Click <b class="text-slate-900">"Call Next Client"</b> to call the next waiting client in line.
                        </p>
                    </div>

                    <!-- Serving State (When client active) -->
                    <div id="servingState" class="hidden">
                        <div class="flex flex-col md:flex-row items-center justify-between gap-6 py-2">
                            <div>
                                <div class="text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center gap-2">
                                    <span>Ticket Number</span>
                                    <span id="currentPriorityBadge" class="hidden text-[11px] px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 border border-amber-400 font-black">★ PRIORITY</span>
                                </div>
                                <div id="currentTicketNum" class="text-6xl md:text-7xl font-black tracking-tight text-slate-900 mt-1">#00</div>
                                <div id="currentClientName" class="text-2xl md:text-3xl font-black text-blue-700 uppercase mt-1">CLIENT NAME</div>
                                <div id="currentClientMeta" class="flex flex-wrap items-center gap-2 mt-2 text-xs font-bold">
                                    <span id="currentClientGender" class="px-2.5 py-0.5 rounded-md bg-blue-50 text-blue-800 border border-blue-200">👨 Male</span>
                                    <span id="currentClientCategory" class="px-2.5 py-0.5 rounded-md bg-emerald-50 text-emerald-800 border border-emerald-200">✈️ Land-Based</span>
                                    <span id="currentClientContact" class="px-2.5 py-0.5 rounded-md bg-slate-100 text-slate-700 border border-slate-300">📞 --</span>
                                    <span id="currentClientCompanions" class="px-2.5 py-0.5 rounded-md bg-purple-50 text-purple-800 border border-purple-200">👥 0 Companions</span>
                                </div>
                            </div>

                            <!-- Live Service Timer -->
                            <div class="text-center md:text-right bg-slate-50 px-6 py-4 rounded-xl border border-slate-200">
                                <div class="text-xs font-bold uppercase text-slate-400 tracking-wider">Service Duration</div>
                                <div id="serviceTimer" class="font-mono text-3xl md:text-4xl font-black text-emerald-600 mt-1">00:00</div>
                                <span class="text-[11px] text-slate-400 font-medium">Stopwatch auto-started</span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Action Controls (Flat Solid Buttons) -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                
                <!-- Call Next (Big Primary Action) -->
                <button 
                    onclick="callNextClient()" 
                    id="callNextBtn"
                    class="md:col-span-2 py-5 px-6 rounded-xl <?= $counterTheme['btn_bg'] ?> font-black text-xl tracking-wide active:scale-[0.99] transition-all flex items-center justify-center gap-3 cursor-pointer shadow-sm"
                >
                    <span class="text-2xl">📢</span>
                    <span>CALL NEXT CLIENT</span>
                </button>

                <!-- Recall / Ring Again -->
                <button 
                    onclick="recallCurrentClient()" 
                    id="recallBtn"
                    disabled
                    class="py-4 px-6 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-800 border border-slate-300 font-black text-sm transition-all flex items-center justify-center gap-2 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
                >
                    <span>🔔</span>
                    <span>Recall / Ring Again</span>
                </button>

                <!-- Complete Transaction & Record PACD Services -->
                <button 
                    onclick="openServiceModal()" 
                    id="completeBtn"
                    disabled
                    class="py-4 px-6 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-sm transition-all flex items-center justify-center gap-2 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer shadow-sm"
                >
                    <span>📋</span>
                    <span>Record Services & Complete</span>
                </button>

                <!-- No Show / Cancel -->
                <button 
                    onclick="cancelClient()" 
                    id="cancelBtn"
                    disabled
                    class="md:col-span-2 py-3 px-4 rounded-xl bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 font-bold text-xs transition-all flex items-center justify-center gap-2 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
                >
                    <span>❌</span>
                    <span>Mark as No-Show / Cancel</span>
                </button>

            </div>

        </div>

        <!-- Right: Upcoming Queue & Counter Audit Stats (1 col) -->
        <div class="space-y-6">

            <!-- Station Audit Stats -->
            <div class="flat-card rounded-2xl p-6 border-2 border-slate-200">
                <h4 class="text-sm font-black text-slate-900 uppercase tracking-wider mb-4 flex items-center gap-2">
                    <span>📊 <?= $counterTheme['name'] ?> Performance</span>
                </h4>

                <div class="grid grid-cols-2 gap-4">
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                        <span class="text-xs text-slate-500 font-bold">Clients Served</span>
                        <div id="statServedCount" class="text-2xl font-black text-slate-900 mt-1">0</div>
                    </div>
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                        <span class="text-xs text-slate-500 font-bold">Avg Service Time</span>
                        <div id="statAvgTime" class="text-2xl font-black text-blue-700 mt-1">0m</div>
                    </div>
                </div>

                <div class="mt-4 pt-4 border-t border-slate-200 flex items-center justify-between text-xs">
                    <span class="text-slate-600 font-bold">Total Waiting:</span>
                    <span id="statWaitingCount" class="font-black text-white px-3 py-0.5 rounded-full bg-blue-700">0</span>
                </div>
            </div>

            <!-- Next in Queue List -->
            <div class="flat-card rounded-2xl p-6 border-2 border-slate-200">
                <div class="flex items-center justify-between mb-4">
                    <h4 class="text-sm font-black text-slate-900 flex items-center gap-2">
                        <span>⏳ Waiting in <?= $counterId === 3 ? 'Cash Queue' : 'PA Queue' ?></span>
                    </h4>
                    <span class="text-xs text-slate-500 font-bold" id="queueCountIndicator">0 in line</span>
                </div>

                <div id="upcomingQueueList" class="space-y-2 max-h-80 overflow-y-auto pr-1">
                    <div class="text-xs text-slate-400 text-center py-4 font-medium">Checking queue...</div>
                </div>
            </div>

        </div>

    </main>

    <!-- Modal: Duty Officer Check-In & Selection -->
    <div id="officerCheckinModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white border-2 border-slate-300 rounded-2xl max-w-md w-full shadow-2xl overflow-hidden">
            <div class="px-6 py-4 <?= $counterTheme['banner_bg'] ?> text-white flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <span class="text-2xl">👤</span>
                    <div>
                        <h3 class="text-base font-black">Duty Officer Station Check-in</h3>
                        <p class="text-xs opacity-90"><?= $counterTheme['name'] ?> (<?= $counterTheme['station_label'] ?>)</p>
                    </div>
                </div>
                <button type="button" onclick="closeDutyOfficerModal()" class="w-8 h-8 rounded-lg bg-white/20 hover:bg-white/30 text-white flex items-center justify-center font-black transition cursor-pointer text-sm">✕</button>
            </div>
            <div class="p-6 space-y-4">
                <p class="text-xs text-slate-600 leading-relaxed">
                    Select your name from the official roster or type your <b>Full Name</b>. Your name will reflect on all client logs and PSD Head monitoring reports.
                </p>
                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1">
                        Select Duty Officer <span class="text-red-500">*</span>
                    </label>
                    <select 
                        id="officerSelectDropdown" 
                        onchange="onOfficerDropdownChange(this.value)"
                        class="w-full text-xs font-bold border-2 border-slate-300 rounded-xl px-3 py-2.5 mb-3 focus:border-blue-700 focus:outline-none bg-white cursor-pointer"
                    >
                        <option value="">-- Choose from Officer Roster (<?= count($officersList) ?> available) --</option>
                        <?php foreach ($officersList as $off): ?>
                            <option value="<?= htmlspecialchars($off['name']) ?>">
                                <?= htmlspecialchars($off['name']) ?><?= !empty($off['designation']) ? ' — ' . htmlspecialchars($off['designation']) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label class="block text-[11px] font-bold text-slate-600 mb-1">
                        Or Type / Search Name:
                    </label>
                    <input 
                        type="text" 
                        id="officerCheckinInput" 
                        list="dutyOfficersDatalist"
                        placeholder="Type name here (e.g. VIRNA AGBAYANI)" 
                        class="w-full text-sm font-bold border-2 border-slate-300 rounded-xl px-3.5 py-2.5 focus:border-blue-700 focus:outline-none uppercase"
                    >
                    <datalist id="dutyOfficersDatalist">
                        <?php foreach ($officersList as $off): ?>
                            <option value="<?= htmlspecialchars($off['name']) ?>"><?= !empty($off['designation']) ? htmlspecialchars($off['designation']) : '' ?></option>
                        <?php endforeach; ?>
                    </datalist>
                </div>
                <div class="pt-2 flex items-center gap-2">
                    <button 
                        type="button" 
                        onclick="closeDutyOfficerModal()" 
                        class="py-3 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer"
                    >
                        Cancel
                    </button>
                    <button 
                        type="button" 
                        onclick="saveOfficerCheckin()" 
                        class="flex-1 py-3 rounded-xl <?= $counterTheme['btn_bg'] ?> font-black text-xs transition cursor-pointer shadow-sm"
                    >
                        ✓ Confirm & Start Serving
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Record PACD Services & Complete Transaction -->
    <div id="serviceModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white border-2 border-slate-300 rounded-2xl max-w-2xl w-full max-h-[90vh] flex flex-col shadow-2xl overflow-hidden">
            
            <!-- Modal Header -->
            <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between border-b border-slate-800">
                <div class="flex items-center gap-3">
                    <span class="w-10 h-10 rounded-xl bg-blue-600 flex items-center justify-center text-xl font-black">📋</span>
                    <div>
                        <h3 class="text-base font-black tracking-tight flex items-center gap-2">
                            <span>Record PACD Services & Complete</span>
                            <span id="modalTicketBadge" class="text-xs px-2.5 py-0.5 rounded bg-blue-500 text-white font-bold">#00</span>
                        </h3>
                        <p class="text-xs text-slate-400 font-medium">Select programs/services inquired, offered, or availed by the client.</p>
                    </div>
                </div>
                <button onclick="closeServiceModal()" class="w-8 h-8 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 flex items-center justify-center font-black transition cursor-pointer">✕</button>
            </div>

            <!-- Modal Body (Scrollable) -->
            <div class="p-6 overflow-y-auto space-y-5 flex-1">
                
                <!-- Client Details & Demographics Verification -->
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 mb-3">
                        <div>
                            <span class="text-[10px] uppercase font-black tracking-wider text-slate-400">Client Name</span>
                            <h4 id="modalClientFullName" class="text-lg font-black text-slate-900 uppercase">--</h4>
                            <div id="modalClientContact" class="text-xs text-slate-500 font-semibold">📞 No contact specified</div>
                            <div id="modalClientCompanions" class="text-xs text-purple-700 font-bold mt-0.5">👥 0 Companions</div>
                        </div>

                        <!-- Officer Input -->
                        <div class="w-full md:w-56">
                            <label class="block text-[10px] uppercase font-black tracking-wider text-slate-500 mb-1">Duty Officer</label>
                            <input 
                                type="text" 
                                id="modalDutyOfficer" 
                                list="dutyOfficersDatalist"
                                placeholder="e.g. Officer Name" 
                                class="w-full text-xs font-bold bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 focus:border-blue-700 focus:outline-none uppercase"
                            >
                        </div>
                    </div>

                    <!-- Gender & OFW Category Toggles (Pre-filled, staff can adjust) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-3 border-t border-slate-200">
                        <div>
                            <span class="block text-[10px] uppercase font-black tracking-wider text-slate-500 mb-1">Sex / Gender</span>
                            <div class="grid grid-cols-2 gap-2">
                                <label class="flex items-center justify-center gap-1.5 py-1.5 px-2 rounded-lg border border-slate-300 cursor-pointer font-bold text-xs select-none has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50 has-[:checked]:text-blue-800 transition">
                                    <input type="radio" name="modal_gender" value="Male" id="mGenderMale" class="hidden">
                                    <span>👨 Male</span>
                                </label>
                                <label class="flex items-center justify-center gap-1.5 py-1.5 px-2 rounded-lg border border-slate-300 cursor-pointer font-bold text-xs select-none has-[:checked]:border-pink-600 has-[:checked]:bg-pink-50 has-[:checked]:text-pink-800 transition">
                                    <input type="radio" name="modal_gender" value="Female" id="mGenderFemale" class="hidden">
                                    <span>👩 Female</span>
                                </label>
                            </div>
                        </div>

                        <div>
                            <span class="block text-[10px] uppercase font-black tracking-wider text-slate-500 mb-1">OFW Classification</span>
                            <div class="grid grid-cols-2 gap-2">
                                <label class="flex items-center justify-center gap-1.5 py-1.5 px-2 rounded-lg border border-slate-300 cursor-pointer font-bold text-xs select-none has-[:checked]:border-blue-700 has-[:checked]:bg-blue-600 has-[:checked]:text-white transition">
                                    <input type="radio" name="modal_ofw_cat" value="Land-Based" id="mCatLand" class="hidden">
                                    <span>✈️ Land-Based</span>
                                </label>
                                <label class="flex items-center justify-center gap-1.5 py-1.5 px-2 rounded-lg border border-slate-300 cursor-pointer font-bold text-xs select-none has-[:checked]:border-emerald-700 has-[:checked]:bg-emerald-600 has-[:checked]:text-white transition">
                                    <input type="radio" name="modal_ofw_cat" value="Sea-Based" id="mCatSea" class="hidden">
                                    <span>⚓ Sea-Based</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Program Selector Header with Quick Search -->
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label class="text-xs font-black uppercase tracking-wider text-slate-700 flex items-center gap-2">
                            <span>Services & Programs Availed / Inquired</span>
                            <span id="selectedCountBadge" class="text-[11px] px-2 py-0.2 rounded-full bg-blue-700 text-white font-black">0 selected</span>
                        </label>
                        <span class="text-[11px] text-slate-500 font-medium">Multiple selection allowed</span>
                    </div>

                    <!-- Search Input -->
                    <div class="relative mb-3">
                        <input 
                            type="text" 
                            id="programSearchInput" 
                            oninput="filterPrograms(this.value)"
                            placeholder="🔍 Type to filter programs (e.g. SESP, Balik-Pinas, WAP, E-Card, Repatriation)..." 
                            class="w-full text-xs font-bold bg-white border-2 border-slate-300 rounded-xl px-3.5 py-2.5 focus:border-blue-700 focus:outline-none transition"
                        >
                    </div>

                    <!-- Program Categories & Checkboxes Container -->
                    <div id="programListContainer" class="space-y-4 max-h-72 overflow-y-auto pr-1 border border-slate-200 rounded-xl p-3 bg-slate-50/50">
                        <div class="text-xs text-slate-400 text-center py-6 font-medium">Loading programs catalog...</div>
                    </div>
                </div>

                <!-- Custom Service Input if Others -->
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <label class="block text-[10px] uppercase font-black tracking-wider text-slate-600 mb-1">
                        Other Inquiries / Remarks (Optional)
                    </label>
                    <input 
                        type="text" 
                        id="modalCustomRemarks" 
                        placeholder="e.g. Inquired about legal assistance, document verification, etc." 
                        class="w-full text-xs font-semibold bg-white border border-slate-300 rounded-lg px-3 py-2 focus:border-blue-700 focus:outline-none"
                    >
                </div>

            </div>

            <!-- Modal Footer -->
            <div class="px-6 py-4 bg-slate-100 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <button 
                    type="button" 
                    onclick="quickComplete()" 
                    class="py-2.5 px-4 rounded-xl text-slate-600 hover:text-slate-900 hover:bg-slate-200 font-bold text-xs transition cursor-pointer"
                >
                    ⚡ Quick Complete (No Services)
                </button>

                <div class="flex items-center gap-2">
                    <button 
                        type="button" 
                        onclick="closeServiceModal()" 
                        class="py-2.5 px-4 rounded-xl bg-white hover:bg-slate-200 border border-slate-300 font-bold text-xs text-slate-700 transition cursor-pointer"
                    >
                        Cancel
                    </button>
                    <button 
                        type="button" 
                        id="saveServiceBtn"
                        onclick="submitServiceRecord()" 
                        class="py-2.5 px-5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs transition flex items-center gap-2 shadow-sm cursor-pointer"
                    >
                        <span>💾</span>
                        <span>Save & Complete Ticket</span>
                    </button>
                </div>
            </div>

        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 py-3 text-center text-xs text-slate-500 font-medium">
        Overseas Workers Welfare Administration • <?= $counterTheme['name'] ?> Online
    </footer>

    <script>
        const COUNTER_ID = <?= $counterId ?>;
        const TODAY_DATE = '<?= $today ?>';
        let serverOfficerName = <?= json_encode($serverOfficerName) ?>;
        let currentServing = null;
        let timerInterval = null;
        let serviceStartTime = null;
        let serviceCatalogGrouped = null;
        let selectedServices = new Map(); // key -> { service_id, service_category, service_name, action_type }

        function updateClock() {
            document.getElementById('liveClock').textContent = new Date().toLocaleTimeString();
        }
        setInterval(updateClock, 1000);
        updateClock();

        function startTimer(calledAtStr) {
            clearInterval(timerInterval);
            if (!calledAtStr) {
                document.getElementById('serviceTimer').textContent = '00:00';
                return;
            }
            serviceStartTime = new Date(calledAtStr.split('.')[0].replace(/-/g, '/')).getTime();

            function tick() {
                const now = new Date().getTime();
                const diff = Math.max(0, Math.floor((now - serviceStartTime) / 1000));
                const mins = String(Math.floor(diff / 60)).padStart(2, '0');
                const secs = String(diff % 60).padStart(2, '0');
                document.getElementById('serviceTimer').textContent = `${mins}:${secs}`;
            }

            tick();
            timerInterval = setInterval(tick, 1000);
        }

        function stopTimer() {
            clearInterval(timerInterval);
            document.getElementById('serviceTimer').textContent = '00:00';
        }

        let isFetchingStaff = false;
        async function fetchStaffState() {
            if (isFetchingStaff) return;
            isFetchingStaff = true;
            try {
                const res = await fetch(`api/queue.php?action=get_staff_state&counter_id=${COUNTER_ID}`);
                const data = await res.json();
                if (data.success) {
                    renderState(data);
                }
            } catch (err) {
                console.error('Fetch error:', err);
            } finally {
                isFetchingStaff = false;
            }
        }

        function formatPriorityLabel(type, note) {
            if (!type) return 'PRIORITY';
            if (type === 'SENIOR') return 'SENIOR CITIZEN';
            if (type === 'PREGNANT') return 'PREGNANT WOMAN';
            if (type === 'OTHER') return note ? `OTHER (${note.toUpperCase()})` : 'PRIORITY (OTHER)';
            return type;
        }

        function renderState(data) {
            if (data.duty_officer) {
                serverOfficerName = data.duty_officer;
                const cur = getOfficerName();
                if (!cur || cur === 'Not Logged In') {
                    updateOfficerDisplay(data.duty_officer);
                }
            }

            const idleEl = document.getElementById('idleState');
            const servingEl = document.getElementById('servingState');
            const recallBtn = document.getElementById('recallBtn');
            const completeBtn = document.getElementById('completeBtn');
            const cancelBtn = document.getElementById('cancelBtn');
            const callBadge = document.getElementById('callCountBadge');
            const prioBadge = document.getElementById('currentPriorityBadge');

            currentServing = data.current;

            if (currentServing) {
                idleEl.classList.add('hidden');
                servingEl.classList.remove('hidden');

                if (prioBadge) {
                    if (Number(currentServing.is_priority) === 1) {
                        prioBadge.textContent = `★ PRIORITY – ${formatPriorityLabel(currentServing.priority_type, currentServing.priority_note)}`;
                        prioBadge.classList.remove('hidden');
                    } else {
                        prioBadge.classList.add('hidden');
                    }
                }

                document.getElementById('currentTicketNum').textContent = '#' + String(currentServing.ticket_num).padStart(2, '0');
                document.getElementById('currentClientName').textContent = currentServing.full_name || currentServing.first_name;

                // Demographics
                const gender = currentServing.gender || 'Male';
                const ofwCat = currentServing.ofw_category || 'Land-Based';
                document.getElementById('currentClientGender').textContent = (gender === 'Female' ? '👩 Female' : '👨 Male');
                document.getElementById('currentClientCategory').textContent = (ofwCat === 'Sea-Based' ? '⚓ Sea-Based' : '✈️ Land-Based');
                document.getElementById('currentClientContact').textContent = currentServing.contact_num ? ('📞 ' + currentServing.contact_num) : '📞 No contact';

                const companions = parseInt(currentServing.companion_count || 0);
                const compEl = document.getElementById('currentClientCompanions');
                if (compEl) {
                    compEl.textContent = `👥 ${companions} Companion${companions === 1 ? '' : 's'}`;
                    compEl.className = companions > 0
                        ? "px-2.5 py-0.5 rounded-md bg-purple-100 text-purple-800 border border-purple-300 font-bold"
                        : "px-2.5 py-0.5 rounded-md bg-slate-100 text-slate-700 border border-slate-300";
                }

                callBadge.classList.remove('hidden');
                callBadge.textContent = `Called ${currentServing.called_count}x`;

                recallBtn.disabled = false;
                completeBtn.disabled = false;
                cancelBtn.disabled = false;

                if (!timerInterval && currentServing.called_at) {
                    startTimer(currentServing.called_at);
                }
            } else {
                idleEl.classList.remove('hidden');
                servingEl.classList.add('hidden');
                callBadge.classList.add('hidden');
                if (prioBadge) prioBadge.classList.add('hidden');

                recallBtn.disabled = true;
                completeBtn.disabled = true;
                cancelBtn.disabled = true;

                stopTimer();
            }

            document.getElementById('statServedCount').textContent = data.served_today;
            document.getElementById('statAvgTime').textContent = data.avg_service_mins + 'm';
            document.getElementById('statWaitingCount').textContent = data.total_waiting;
            document.getElementById('queueCountIndicator').textContent = `${data.total_waiting} in line`;

            const queueListEl = document.getElementById('upcomingQueueList');
            if (data.next_list && data.next_list.length > 0) {
                queueListEl.innerHTML = data.next_list.map((item, idx) => {
                    const isPrio = Number(item.is_priority) === 1;
                    const rowClass = isPrio
                        ? 'bg-amber-50/80 border-amber-300'
                        : 'bg-slate-50 border-slate-200';
                    const numBadgeClass = isPrio
                        ? 'bg-amber-500 text-white'
                        : (COUNTER_ID === 3 ? 'bg-[#047857] text-white' : 'bg-blue-700 text-white');
                    const prioTag = isPrio
                        ? `<span class="text-[10px] px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 border border-amber-400 font-black">★ ${escapeHtml(formatPriorityLabel(item.priority_type, item.priority_note))}</span>`
                        : '';

                    return `
                        <div class="flex items-center justify-between gap-2 p-2.5 rounded-lg border ${rowClass}">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="w-7 h-7 rounded ${numBadgeClass} font-black flex items-center justify-center text-xs shrink-0">
                                    #${String(item.ticket_num).padStart(2, '0')}
                                </span>
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-800 text-sm truncate">${escapeHtml(item.first_name)}</div>
                                    ${prioTag}
                                </div>
                            </div>
                            <span class="text-xs text-slate-500 font-bold shrink-0">${idx === 0 ? 'Next in line' : 'Queue ' + (idx + 1)}</span>
                        </div>
                    `;
                }).join('');
            } else {
                const emptyLabel = (COUNTER_ID === 3) ? 'No Cash Counter clients currently waiting.' : 'No PA Counter clients currently waiting.';
                queueListEl.innerHTML = `<div class="text-xs text-slate-400 text-center py-6 font-medium">${emptyLabel}</div>`;
            }
        }

        async function loadServiceCatalog() {
            if (serviceCatalogGrouped) return;
            try {
                const res = await fetch('api/queue.php?action=get_service_catalog');
                const data = await res.json();
                if (data.success) {
                    serviceCatalogGrouped = data.grouped;
                    renderProgramCatalog();
                }
            } catch (err) {
                console.error(err);
            }
        }

        function renderProgramCatalog(filterQuery = '') {
            const container = document.getElementById('programListContainer');
            if (!serviceCatalogGrouped) return;

            const q = filterQuery.toLowerCase().trim();
            let html = '';
            let totalRendered = 0;

            const categoryIcons = {
                'EDUCATIONAL AND TRAINING & SCHOLARSHIPS PROGRAM': '🎓',
                'SOCIAL PROTECTION AND WELFARE SERVICES': '🛡️',
                'REPATRIATION RELATED SERVICES': '✈️',
                'MEMBERSHIP PROMOTION': '💳',
                'OTHERS': '📌'
            };

            for (const [catName, items] of Object.entries(serviceCatalogGrouped)) {
                const matchingItems = items.filter(it => !q || it.service_name.toLowerCase().includes(q) || catName.toLowerCase().includes(q));

                if (matchingItems.length > 0) {
                    const icon = categoryIcons[catName] || '📂';
                    html += `
                        <div class="program-category-group mb-3">
                            <div class="flex items-center gap-1.5 py-1 px-2 mb-1.5 rounded-md bg-slate-200/80 text-slate-800 font-black text-[11px] uppercase tracking-wide">
                                <span>${icon}</span>
                                <span>${escapeHtml(catName)}</span>
                                <span class="ml-auto text-[10px] text-slate-500 font-bold">(${matchingItems.length})</span>
                            </div>
                            <div class="space-y-1 pl-1">
                    `;

                    for (const item of matchingItems) {
                        totalRendered++;
                        const isChecked = selectedServices.has(item.id);
                        const curAction = isChecked ? selectedServices.get(item.id).action_type : 'Inquired';

                        html += `
                            <div class="p-2 rounded-lg border transition ${isChecked ? 'bg-blue-50/70 border-blue-400' : 'bg-white border-slate-200 hover:border-slate-300'}">
                                <div class="flex items-center justify-between gap-2">
                                    <label class="flex items-center gap-2.5 cursor-pointer flex-1 select-none">
                                        <input 
                                            type="checkbox" 
                                            value="${item.id}" 
                                            data-category="${escapeHtml(catName)}" 
                                            data-name="${escapeHtml(item.service_name)}"
                                            ${isChecked ? 'checked' : ''} 
                                            onchange="toggleServiceSelection(${item.id}, '${escapeHtml(catName)}', '${escapeHtml(item.service_name)}', this.checked)"
                                            class="w-4 h-4 text-blue-700 rounded border-slate-300 focus:ring-blue-500 cursor-pointer"
                                        >
                                        <span class="text-xs font-bold text-slate-800">${escapeHtml(item.service_name)}</span>
                                    </label>
                                    
                                    ${isChecked ? `
                                        <div class="flex items-center gap-1 bg-white border border-blue-300 rounded-md p-0.5 text-[10px] font-bold">
                                            <label class="px-1.5 py-0.5 rounded cursor-pointer ${curAction === 'Inquired' ? 'bg-blue-700 text-white' : 'text-slate-600'}">
                                                <input type="radio" name="action_${item.id}" value="Inquired" ${curAction === 'Inquired' ? 'checked' : ''} onchange="updateServiceAction(${item.id}, 'Inquired')" class="hidden"> Inquired
                                            </label>
                                            <label class="px-1.5 py-0.5 rounded cursor-pointer ${curAction === 'Offered' ? 'bg-amber-600 text-white' : 'text-slate-600'}">
                                                <input type="radio" name="action_${item.id}" value="Offered" ${curAction === 'Offered' ? 'checked' : ''} onchange="updateServiceAction(${item.id}, 'Offered')" class="hidden"> Offered
                                            </label>
                                            <label class="px-1.5 py-0.5 rounded cursor-pointer ${curAction === 'Availed' ? 'bg-emerald-600 text-white' : 'text-slate-600'}">
                                                <input type="radio" name="action_${item.id}" value="Availed" ${curAction === 'Availed' ? 'checked' : ''} onchange="updateServiceAction(${item.id}, 'Availed')" class="hidden"> Availed
                                            </label>
                                        </div>
                                    ` : ''}
                                </div>
                            </div>
                        `;
                    }

                    html += `
                            </div>
                        </div>
                    `;
                }
            }

            if (totalRendered === 0) {
                html = `<div class="text-xs text-slate-400 text-center py-6 font-medium">No programs match "${escapeHtml(filterQuery)}".</div>`;
            }

            container.innerHTML = html;
        }

        function filterPrograms(val) {
            renderProgramCatalog(val);
        }

        function toggleServiceSelection(id, category, name, isChecked) {
            if (isChecked) {
                selectedServices.set(id, {
                    service_id: id,
                    service_category: category,
                    service_name: name,
                    action_type: 'Inquired'
                });
            } else {
                selectedServices.delete(id);
            }
            document.getElementById('selectedCountBadge').textContent = `${selectedServices.size} selected`;
            const q = document.getElementById('programSearchInput').value;
            renderProgramCatalog(q);
        }

        function updateServiceAction(id, actionType) {
            if (selectedServices.has(id)) {
                selectedServices.get(id).action_type = actionType;
            }
            const q = document.getElementById('programSearchInput').value;
            renderProgramCatalog(q);
        }

        function getOfficerName() {
            const checkinDate = localStorage.getItem('owwa_duty_officer_date_' + COUNTER_ID);
            const localName = (checkinDate === TODAY_DATE) ? (localStorage.getItem('owwa_duty_officer_counter_' + COUNTER_ID) || '') : '';
            return localName || serverOfficerName || '';
        }

        function promptDutyOfficerModal(focus = false) {
            const current = getOfficerName();
            const input = document.getElementById('officerCheckinInput');
            const select = document.getElementById('officerSelectDropdown');
            if (input) input.value = current;
            if (select) {
                select.value = '';
                for (let opt of select.options) {
                    if (opt.value && opt.value.trim().toUpperCase() === current.trim().toUpperCase()) {
                        select.value = opt.value;
                        break;
                    }
                }
            }
            document.getElementById('officerCheckinModal').classList.remove('hidden');
            if (focus && input) {
                setTimeout(() => input.focus(), 150);
            }
        }

        function closeDutyOfficerModal() {
            document.getElementById('officerCheckinModal').classList.add('hidden');
        }

        function onOfficerDropdownChange(val) {
            if (val) {
                document.getElementById('officerCheckinInput').value = val;
            }
        }

        function updateOfficerDisplay(name) {
            const el = document.getElementById('headerOfficerName');
            if (el) {
                el.textContent = name || 'Not Logged In';
                el.title = name || 'Not Logged In';
            }
            const modalInput = document.getElementById('modalDutyOfficer');
            if (modalInput) {
                modalInput.value = name || '';
            }
        }

        async function saveOfficerCheckin() {
            const input = document.getElementById('officerCheckinInput');
            const select = document.getElementById('officerSelectDropdown');
            let name = (input ? input.value : '').trim() || (select ? select.value : '').trim();
            name = name.toUpperCase();
            if (!name) {
                alert('Please select or enter your Full Name before proceeding.');
                return;
            }

            localStorage.setItem('owwa_duty_officer_counter_' + COUNTER_ID, name);
            localStorage.setItem('owwa_duty_officer_date_' + COUNTER_ID, TODAY_DATE);
            localStorage.setItem('owwa_duty_officer', name);
            serverOfficerName = name;
            updateOfficerDisplay(name);

            // Sync with backend database
            try {
                const fd = new FormData();
                fd.append('action', 'set_duty_officer');
                fd.append('counter_id', COUNTER_ID);
                fd.append('duty_officer', name);
                await fetch('api/queue.php', { method: 'POST', body: fd });
            } catch(e) {}

            closeDutyOfficerModal();
        }

        function openServiceModal() {
            if (!currentServing) {
                alert('No client is currently being served at this counter.');
                return;
            }

            if (!getOfficerName()) {
                promptDutyOfficerModal(true);
                return;
            }

            // Fill header details
            document.getElementById('modalTicketBadge').textContent = '#' + String(currentServing.ticket_num).padStart(2, '0');
            document.getElementById('modalClientFullName').textContent = currentServing.full_name || currentServing.first_name;
            document.getElementById('modalClientContact').textContent = currentServing.contact_num ? ('📞 ' + currentServing.contact_num) : '📞 No contact specified';

            const modalCompanions = parseInt(currentServing.companion_count || 0);
            const modalCompEl = document.getElementById('modalClientCompanions');
            if (modalCompEl) {
                modalCompEl.textContent = `👥 ${modalCompanions} Companion${modalCompanions === 1 ? '' : 's'}`;
            }

            // Pre-fill gender & OFW category
            const isFemale = currentServing.gender === 'Female';
            document.getElementById('mGenderFemale').checked = isFemale;
            document.getElementById('mGenderMale').checked = !isFemale;

            const isSea = currentServing.ofw_category === 'Sea-Based';
            document.getElementById('mCatSea').checked = isSea;
            document.getElementById('mCatLand').checked = !isSea;

            // Duty Officer name from helper
            const savedOfficer = getOfficerName();
            document.getElementById('modalDutyOfficer').value = savedOfficer;

            // Reset selections
            selectedServices.clear();
            document.getElementById('selectedCountBadge').textContent = '0 selected';
            document.getElementById('programSearchInput').value = '';
            document.getElementById('modalCustomRemarks').value = '';

            // Load and render catalog
            loadServiceCatalog().then(() => {
                renderProgramCatalog();
            });

            document.getElementById('serviceModal').classList.remove('hidden');
        }

        function closeServiceModal() {
            document.getElementById('serviceModal').classList.add('hidden');
        }

        async function submitServiceRecord() {
            let officerName = document.getElementById('modalDutyOfficer').value.trim() || getOfficerName();
            if (!officerName) {
                alert('Please enter your Full Name.');
                promptDutyOfficerModal(true);
                return;
            }
            localStorage.setItem('owwa_duty_officer_counter_' + COUNTER_ID, officerName);
            localStorage.setItem('owwa_duty_officer', officerName);
            updateOfficerDisplay(officerName);

            const gender = document.querySelector('input[name="modal_gender"]:checked')?.value || 'Male';
            const ofwCat = document.querySelector('input[name="modal_ofw_cat"]:checked')?.value || 'Land-Based';
            const remarks = document.getElementById('modalCustomRemarks').value.trim();

            const servicesArray = Array.from(selectedServices.values());

            // If custom remarks entered without specific service checked, append as custom OTHERS service
            if (servicesArray.length === 0 && remarks) {
                servicesArray.push({
                    service_id: null,
                    service_category: 'OTHERS',
                    service_name: remarks,
                    action_type: 'Inquired'
                });
            }

            const btn = document.getElementById('saveServiceBtn');
            btn.disabled = true;
            btn.classList.add('opacity-50');

            try {
                const formData = new FormData();
                formData.append('action', 'complete_with_services');
                formData.append('counter_id', COUNTER_ID);
                formData.append('queue_id', currentServing.id);
                formData.append('duty_officer', officerName || 'Duty Officer');
                formData.append('gender', gender);
                formData.append('ofw_category', ofwCat);
                formData.append('remarks', remarks);
                formData.append('services', JSON.stringify(servicesArray));

                const res = await fetch('api/queue.php', { method: 'POST', body: formData });
                const json = await res.json();

                if (json.success) {
                    closeServiceModal();
                    stopTimer();
                    fetchStaffState();
                } else {
                    alert(json.message || 'Error saving services.');
                }
            } catch (err) {
                alert('Connection error: ' + (err?.message || 'Please check network and try again.'));
            } finally {
                btn.disabled = false;
                btn.classList.remove('opacity-50');
            }
        }

        async function quickComplete() {
            if (!confirm('Mark transaction as completed without logging specific programs?')) return;
            try {
                const formData = new FormData();
                formData.append('action', 'complete');
                formData.append('counter_id', COUNTER_ID);

                const res = await fetch('api/queue.php', { method: 'POST', body: formData });
                const json = await res.json();
                if (json.success) {
                    closeServiceModal();
                    stopTimer();
                    fetchStaffState();
                }
            } catch (err) {
                alert('Connection error: ' + (err?.message || 'Please check network and try again.'));
            }
        }

        async function callNextClient() {
            if (!getOfficerName()) {
                promptDutyOfficerModal(true);
                return;
            }

            const btn = document.getElementById('callNextBtn');
            btn.disabled = true;
            btn.classList.add('opacity-50');

            try {
                const formData = new FormData();
                formData.append('action', 'call_next');
                formData.append('counter_id', COUNTER_ID);

                const res = await fetch('api/queue.php', { method: 'POST', body: formData });
                const json = await res.json();

                if (json.success) {
                    stopTimer();
                    fetchStaffState();
                } else {
                    alert(json.message);
                }
            } catch (err) {
                alert('Connection error: ' + (err?.message || 'Please check network and try again.'));
            } finally {
                btn.disabled = false;
                btn.classList.remove('opacity-50');
            }
        }

        async function recallCurrentClient() {
            if (!getOfficerName()) {
                promptDutyOfficerModal(true);
                return;
            }

            try {
                const formData = new FormData();
                formData.append('action', 'recall');
                formData.append('counter_id', COUNTER_ID);

                const res = await fetch('api/queue.php', { method: 'POST', body: formData });
                const json = await res.json();
                if (json.success) {
                    fetchStaffState();
                } else {
                    alert(json.message);
                }
            } catch (err) {
                alert('Connection error: ' + (err?.message || 'Please check network and try again.'));
            }
        }

        async function cancelClient() {
            if (!confirm('Are you sure you want to mark this client as No-Show / Cancelled?')) return;
            try {
                const formData = new FormData();
                formData.append('action', 'cancel');
                formData.append('counter_id', COUNTER_ID);

                const res = await fetch('api/queue.php', { method: 'POST', body: formData });
                const json = await res.json();
                if (json.success) {
                    fetchStaffState();
                }
            } catch (err) {
                alert('Connection error: ' + (err?.message || 'Please check network and try again.'));
            }
        }

        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        window.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeServiceModal();
            }
        });

        document.getElementById('officerCheckinInput')?.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                saveOfficerCheckin();
            }
        });

        // Initialize Duty Officer check-in on start
        const existingOfficer = getOfficerName();
        if (!existingOfficer) {
            promptDutyOfficerModal(true);
        } else {
            updateOfficerDisplay(existingOfficer);
            // Sync with backend
            const fd = new FormData();
            fd.append('action', 'set_duty_officer');
            fd.append('counter_id', COUNTER_ID);
            fd.append('duty_officer', existingOfficer);
            fetch('api/queue.php', { method: 'POST', body: fd }).catch(() => {});
        }

        loadServiceCatalog();
        fetchStaffState();
        setInterval(fetchStaffState, 2500);
    </script>
</body>
</html>
