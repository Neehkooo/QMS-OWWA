<?php
require_once dirname(__DIR__) . '/config/db.php';

try {
    // 1. Insert auto-reset settings if not exist
    $defaults = [
        'auto_reset_enabled' => '1',
        'auto_reset_time' => '08:00',
        'last_auto_reset_date' => date('Y-m-d'),
        'last_auto_reset_time' => date('Y-m-d H:i:s')
    ];

    $ins = $pdo->prepare("INSERT INTO settings (setting_key, setting_value, updated_at) VALUES (?, ?, NOW()) ON CONFLICT (setting_key) DO NOTHING");
    foreach ($defaults as $k => $v) {
        $ins->execute([$k, $v]);
    }
    echo "Default settings configured successfully.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
