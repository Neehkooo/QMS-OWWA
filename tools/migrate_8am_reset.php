<?php
require_once dirname(__DIR__) . '/config/db.php';

try {
    // 1. Alter system_events to allow 'reset'
    $pdo->exec("ALTER TABLE system_events MODIFY COLUMN event_type ENUM('called', 'recalled', 'reset') NOT NULL");
    echo "system_events altered successfully.\n";

    // 2. Insert auto-reset settings if not exist
    $defaults = [
        'auto_reset_enabled' => '1',
        'auto_reset_time' => '08:00',
        'last_auto_reset_date' => date('Y-m-d'),
        'last_auto_reset_time' => date('Y-m-d H:i:s')
    ];

    $ins = $pdo->prepare("INSERT IGNORE INTO settings (setting_key, setting_value, updated_at) VALUES (?, ?, NOW())");
    foreach ($defaults as $k => $v) {
        $ins->execute([$k, $v]);
    }
    echo "Default settings configured successfully.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
