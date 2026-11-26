<?php
// config/db.php - Database connection & auto-table initialization
date_default_timezone_set('Asia/Manila');

$host = '127.0.0.1';
$port = '3306';
$user = 'root';
$pass = '';
$dbname = 'qms_db';

try {
    // 1. Connect to MySQL server without database first to ensure DB exists
    $pdo = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    // 2. Create database if it does not exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$dbname`");

    // 3. Create tables if they do not exist
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS queues (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ticket_num INT NOT NULL,
            queue_date DATE NOT NULL,
            first_name VARCHAR(100) NOT NULL,
            full_name VARCHAR(255) NULL,
            contact_num VARCHAR(50) NULL,
            gender ENUM('Male', 'Female') DEFAULT 'Male',
            ofw_category ENUM('Land-Based', 'Sea-Based') DEFAULT 'Land-Based',
            counter_id INT NULL,
            status ENUM('waiting', 'serving', 'completed', 'cancelled') NOT NULL DEFAULT 'waiting',
            called_count INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            called_at DATETIME NULL,
            completed_at DATETIME NULL,
            INDEX idx_date_status (queue_date, status),
            INDEX idx_counter (counter_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // Safe column migrations for queues if table already existed
    $cols = $pdo->query("SHOW COLUMNS FROM queues")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('full_name', $cols)) {
        $pdo->exec("ALTER TABLE queues ADD COLUMN full_name VARCHAR(255) NULL AFTER first_name");
    }
    if (!in_array('contact_num', $cols)) {
        $pdo->exec("ALTER TABLE queues ADD COLUMN contact_num VARCHAR(50) NULL AFTER full_name");
    }
    if (!in_array('gender', $cols)) {
        $pdo->exec("ALTER TABLE queues ADD COLUMN gender ENUM('Male', 'Female') DEFAULT 'Male' AFTER contact_num");
    }
    if (!in_array('ofw_category', $cols)) {
        $pdo->exec("ALTER TABLE queues ADD COLUMN ofw_category ENUM('Land-Based', 'Sea-Based') DEFAULT 'Land-Based' AFTER gender");
    }
    if (!in_array('service_type', $cols)) {
        $pdo->exec("ALTER TABLE queues ADD COLUMN service_type ENUM('PA', 'CASH') NOT NULL DEFAULT 'PA' AFTER ofw_category");
    }
    if (!in_array('is_priority', $cols)) {
        $pdo->exec("ALTER TABLE queues ADD COLUMN is_priority TINYINT(1) NOT NULL DEFAULT 0 AFTER service_type");
    }
    if (!in_array('priority_type', $cols)) {
        $pdo->exec("ALTER TABLE queues ADD COLUMN priority_type VARCHAR(30) NULL AFTER is_priority");
    }
    if (!in_array('priority_note', $cols)) {
        $pdo->exec("ALTER TABLE queues ADD COLUMN priority_note VARCHAR(100) NULL AFTER priority_type");
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS pacd_service_catalog (
            id INT AUTO_INCREMENT PRIMARY KEY,
            category VARCHAR(100) NOT NULL,
            service_name VARCHAR(255) NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS pacd_client_services (
            id INT AUTO_INCREMENT PRIMARY KEY,
            queue_id INT NOT NULL,
            service_id INT NULL,
            service_category VARCHAR(100) NOT NULL,
            service_name VARCHAR(255) NOT NULL,
            action_type ENUM('Inquired', 'Offered', 'Availed') DEFAULT 'Inquired',
            gender ENUM('Male', 'Female') NOT NULL DEFAULT 'Male',
            ofw_category ENUM('Land-Based', 'Sea-Based') NOT NULL DEFAULT 'Land-Based',
            counter_id INT NULL,
            duty_officer VARCHAR(100) NULL,
            remarks TEXT NULL,
            service_date DATE NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_date_cat (service_date, service_category),
            INDEX idx_queue (queue_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS settings (
            setting_key VARCHAR(100) PRIMARY KEY,
            setting_value TEXT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // Seed pacd_service_catalog if empty
    $catalogCount = (int)$pdo->query("SELECT COUNT(*) FROM pacd_service_catalog")->fetchColumn();
    if ($catalogCount === 0) {
        $services = [
            // 1. EDUCATIONAL AND TRAINING & SCHOLARSHIPS PROGRAM
            ['EDUCATIONAL AND TRAINING & SCHOLARSHIPS PROGRAM', 'Skills for Employment Scholarship Program (SESP)', 1],
            ['EDUCATIONAL AND TRAINING & SCHOLARSHIPS PROGRAM', "Seafarer's Upgrading Program (SUP)", 2],
            ['EDUCATIONAL AND TRAINING & SCHOLARSHIPS PROGRAM', 'Information Technology Training Program (ITTP)', 3],
            ['EDUCATIONAL AND TRAINING & SCHOLARSHIPS PROGRAM', 'Education for Development Scholarship Program (EDSP)', 4],
            ['EDUCATIONAL AND TRAINING & SCHOLARSHIPS PROGRAM', 'OFW Dependents Scholarship Program (ODSP)', 5],
            ['EDUCATIONAL AND TRAINING & SCHOLARSHIPS PROGRAM', 'Education and Livelihood Assistance Program (ELAP) - Educ', 6],
            ['EDUCATIONAL AND TRAINING & SCHOLARSHIPS PROGRAM', 'Congressional Migrant Workers Scholarship Program (CMWSP)', 7],
            ['EDUCATIONAL AND TRAINING & SCHOLARSHIPS PROGRAM', 'Tuloy Aral Program (TAP)', 8],

            // 2. SOCIAL PROTECTION AND WELFARE SERVICES
            ['SOCIAL PROTECTION AND WELFARE SERVICES', 'Welfare Case (RFA)', 9],
            ['SOCIAL PROTECTION AND WELFARE SERVICES', 'Pre-Departure Orientation Seminar (PDOS)', 10],
            ['SOCIAL PROTECTION AND WELFARE SERVICES', 'Balik-Pinas, Balik-Hanapbuhay', 11],
            ['SOCIAL PROTECTION AND WELFARE SERVICES', 'Education and Livelihood Assistance Program (ELAP) - Livelihood', 12],
            ['SOCIAL PROTECTION AND WELFARE SERVICES', 'SLP', 13],
            ['SOCIAL PROTECTION AND WELFARE SERVICES', 'Death and Burial Benefits', 14],
            ['SOCIAL PROTECTION AND WELFARE SERVICES', 'Supplemental Medical Assistance for OFWs (Medplus)', 15],
            ['SOCIAL PROTECTION AND WELFARE SERVICES', 'Regular Disability', 16],
            ['SOCIAL PROTECTION AND WELFARE SERVICES', 'WAP-Illness', 17],
            ['SOCIAL PROTECTION AND WELFARE SERVICES', 'WAP-Disability', 18],
            ['SOCIAL PROTECTION AND WELFARE SERVICES', 'WAP-Bereavement', 19],
            ['SOCIAL PROTECTION AND WELFARE SERVICES', 'WAP-Calamity', 20],
            ['SOCIAL PROTECTION AND WELFARE SERVICES', 'OWWA Rebate Program', 21],

            // 3. REPATRIATION RELATED SERVICES
            ['REPATRIATION RELATED SERVICES', 'Airport Assistance (RWO)', 22],
            ['REPATRIATION RELATED SERVICES', 'Halfway Home Accomodation', 23],
            ['REPATRIATION RELATED SERVICES', 'Medical Assistance / Ambulance Transpo', 24],
            ['REPATRIATION RELATED SERVICES', 'Domestic Transport of NOK', 25],
            ['REPATRIATION RELATED SERVICES', 'Funeral Transport', 26],
            ['REPATRIATION RELATED SERVICES', 'Special Financial Assistance (SFA) MU001 s 2026', 27],
            ['REPATRIATION RELATED SERVICES', 'Psycho-Social Counselling', 28],
            ['REPATRIATION RELATED SERVICES', 'Other SFA (Special Cases)', 29],

            // 4. MEMBERSHIP PROMOTION
            ['MEMBERSHIP PROMOTION', 'COLLECTION', 30],
            ['MEMBERSHIP PROMOTION', 'ECARD', 31],
            ['MEMBERSHIP PROMOTION', '*CHECK RELEASES', 32],

            // 5. OTHERS
            ['OTHERS', 'General Inquiry / Assistance', 33],
            ['OTHERS', 'Document Verification / Authentication', 34]
        ];

        $insStmt = $pdo->prepare("INSERT INTO pacd_service_catalog (category, service_name, sort_order) VALUES (?, ?, ?)");
        foreach ($services as $srv) {
            $insStmt->execute($srv);
        }
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS counters (
            id INT PRIMARY KEY,
            name VARCHAR(50) NOT NULL,
            current_queue_id INT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // Ensure counters table has duty_officer column
    $colCheck = $pdo->query("SHOW COLUMNS FROM counters LIKE 'duty_officer'")->fetch();
    if (!$colCheck) {
        $pdo->exec("ALTER TABLE counters ADD COLUMN duty_officer VARCHAR(150) NULL AFTER name");
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS system_events (
            id INT AUTO_INCREMENT PRIMARY KEY,
            counter_id INT NOT NULL,
            ticket_num INT NOT NULL,
            first_name VARCHAR(100) NOT NULL,
            event_type ENUM('called', 'recalled', 'reset') NOT NULL,
            service_type ENUM('PA', 'CASH') NOT NULL DEFAULT 'PA',
            is_priority TINYINT(1) NOT NULL DEFAULT 0,
            priority_type VARCHAR(30) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // Safe column migrations for system_events
    $evCols = $pdo->query("SHOW COLUMNS FROM system_events")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('service_type', $evCols)) {
        $pdo->exec("ALTER TABLE system_events ADD COLUMN service_type ENUM('PA', 'CASH') NOT NULL DEFAULT 'PA' AFTER event_type");
    }
    if (!in_array('is_priority', $evCols)) {
        $pdo->exec("ALTER TABLE system_events ADD COLUMN is_priority TINYINT(1) NOT NULL DEFAULT 0 AFTER service_type");
    }
    if (!in_array('priority_type', $evCols)) {
        $pdo->exec("ALTER TABLE system_events ADD COLUMN priority_type VARCHAR(30) NULL AFTER is_priority");
    }

    // Initialize Counter 1, Counter 2, and Cash Counter records if missing
    $pdo->exec("
        INSERT IGNORE INTO counters (id, name, current_queue_id) VALUES 
        (1, 'Counter 1', NULL),
        (2, 'Counter 2', NULL),
        (3, 'Cash Counter', NULL);
    ");

    // Duty Officers Catalog / Registry
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS duty_officers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL UNIQUE,
            designation VARCHAR(150) NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    $doCount = (int)$pdo->query("SELECT COUNT(*) FROM duty_officers")->fetchColumn();
    if ($doCount === 0) {
        try {
            $empStmt = $pdo->query("
                SELECT DISTINCT CONCAT(TRIM(first_name), ' ', TRIM(last_name)) as name, designation 
                FROM ohris.employees 
                WHERE is_active = 1 AND first_name != '' AND last_name != ''
                ORDER BY last_name ASC
            ");
            $employees = $empStmt->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($employees)) {
                $ins = $pdo->prepare("INSERT IGNORE INTO duty_officers (name, designation) VALUES (?, ?)");
                foreach ($employees as $emp) {
                    $ins->execute([trim($emp['name']), trim($emp['designation'] ?? 'Staff')]);
                }
            }
        } catch (Exception $e) {
            $defaults = [
                ['VIRNA AGBAYANI', 'OWWO II'],
                ['DOLLY CAMACHO', 'OWWO III'],
                ['RACQUEL CAOILE', 'AO V'],
                ['DONNA KAE AGSAULIO', 'CLERK II'],
                ['GLENA AGUDERA', 'CLERK II'],
                ['GENALYN CAMPOS', 'CLERK II'],
                ['AARON PAUL ADVIENTO', 'CLERK II'],
                ['PRINCESS BASCO', 'CLERK II']
            ];
            $ins = $pdo->prepare("INSERT IGNORE INTO duty_officers (name, designation) VALUES (?, ?)");
            foreach ($defaults as $d) {
                $ins->execute($d);
            }
        }
    }

} catch (PDOException $e) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database connection failed: ' . $e->getMessage()
    ]);
    exit;
}
