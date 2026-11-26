<?php
// tools/auto_reset.php - Standalone CLI runner for 8:00 AM Daily Reset
// Can be called via Windows Task Scheduler, curl, or directly via php CLI

$_GET['action'] = 'noop';
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/api/queue.php';

echo "========================================\n";
echo "OWWA Region 1 QMS - Daily 8:00 AM Reset\n";
echo "Timestamp: " . date('Y-m-d H:i:s') . "\n";
echo "========================================\n";

try {
    execute8amDailyReset($pdo, true);
    echo "✓ SUCCESS: Daily 8:00 AM Reset executed successfully.\n";
    echo "- All queue ticketing reset to Ticket #1\n";
    echo "- Active serving counters set to Idle\n";
    echo "- Duty officers prompted for fresh check-in\n";
    echo "- Broadcast reset event sent to all connected screens\n";
} catch (Exception $e) {
    echo "✗ ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
