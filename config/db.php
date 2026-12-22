<?php
// config/db.php - Supabase PostgreSQL connection & auto-table initialization
date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/env.php';
qms_load_env(dirname(__DIR__) . '/.env');

$host = qms_env('SUPABASE_DB_HOST', 'aws-0-eu-west-1.pooler.supabase.com');
$port = qms_env('SUPABASE_DB_PORT', '5432');
$dbname = qms_env('SUPABASE_DB_NAME', 'postgres');
$user = qms_env('SUPABASE_DB_USER', 'postgres.dbsjlbiribajzpjpjyyc');
$pass = qms_env('SUPABASE_DB_PASS', '');
$sslmode = qms_env('SUPABASE_DB_SSLMODE', 'require');

// Optional DATABASE_URL override (postgresql://user:pass@host:port/dbname?sslmode=require)
$databaseUrl = qms_env('DATABASE_URL', '');
if (!empty($databaseUrl)) {
    $parts = parse_url($databaseUrl);
    if (is_array($parts)) {
        $host = $parts['host'] ?? $host;
        $port = isset($parts['port']) ? (string)$parts['port'] : $port;
        $dbname = isset($parts['path']) ? ltrim($parts['path'], '/') : $dbname;
        $user = isset($parts['user']) ? urldecode($parts['user']) : $user;
        $pass = isset($parts['pass']) ? urldecode($parts['pass']) : $pass;
        if (!empty($parts['query'])) {
            parse_str($parts['query'], $qParams);
            if (!empty($qParams['sslmode'])) {
                $sslmode = $qParams['sslmode'];
            }
        }
    }
}

// Optional override file (not kept in git): config/db.local.php returns
// ['user' => '...', 'pass' => '...', 'host' => '...', 'port' => '...', 'dbname' => '...', 'sslmode' => '...'].
if (file_exists(__DIR__ . '/db.local.php')) {
    $local = require __DIR__ . '/db.local.php';
    if (is_array($local)) {
        $host = $local['host'] ?? $host;
        $port = $local['port'] ?? $port;
        $dbname = $local['dbname'] ?? $dbname;
        $user = $local['user'] ?? $user;
        $pass = $local['pass'] ?? $pass;
        $sslmode = $local['sslmode'] ?? $sslmode;
    }
}

if (!extension_loaded('pdo_pgsql')) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'PHP extension pdo_pgsql is not enabled. Enable extension=pdo_pgsql in php.ini and restart Apache.'
    ]);
    exit;
}

$pdo = null;
$connectError = null;
// The database is remote (Supabase), so opening a new connection takes several
// seconds. Reuse a persistent connection per PHP process instead of reconnecting
// on every poll. connect_timeout stops a dead network from hanging a request.
$dsn = "pgsql:host={$host};port={$port};dbname={$dbname};sslmode={$sslmode};connect_timeout=8";
$opts = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => true,
    PDO::ATTR_PERSISTENT => defined('QMS_DB_USE_PERSISTENT') ? (bool)QMS_DB_USE_PERSISTENT : true,
    PDO::ATTR_TIMEOUT => 10,
];
try {
    $pdo = new PDO($dsn, $user, $pass, $opts);
    $pdo->exec("SET TIME ZONE 'Asia/Manila'");
} catch (PDOException $e) {
    // Stale persistent connection or a failed connect: retry once with a fresh connection.
    try {
        $opts[PDO::ATTR_PERSISTENT] = false;
        $pdo = new PDO($dsn, $user, $pass, $opts);
        $pdo->exec("SET TIME ZONE 'Asia/Manila'");
    } catch (PDOException $e2) {
        $connectError = $e2->getMessage();
    }
}

if (!$pdo) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database connection failed: ' . $connectError
    ]);
    exit;
}

try {
    // Fast local flag so we don't hit Supabase with DDL checks on every poll/page load
    $schemaFlagFile = sys_get_temp_dir() . '/qms_pg_schema_' . md5($host . ':' . $dbname) . '.flag';
    $schemaReady = is_file($schemaFlagFile);

    if (!$schemaReady) {
        $schemaReady = (bool)$pdo->query("SELECT to_regclass('public.admin_users') IS NOT NULL AND to_regclass('public.queues') IS NOT NULL")->fetchColumn();
        if ($schemaReady) {
            @file_put_contents($schemaFlagFile, date('c'));
        }
    }

    if (!$schemaReady) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS queues (
                id SERIAL PRIMARY KEY,
                ticket_num INT NOT NULL,
                queue_date DATE NOT NULL,
                first_name VARCHAR(100) NOT NULL,
                full_name VARCHAR(255) NULL,
                contact_num VARCHAR(50) NULL,
                gender VARCHAR(10) NOT NULL DEFAULT 'Male' CHECK (gender IN ('Male', 'Female')),
                ofw_category VARCHAR(20) NOT NULL DEFAULT 'Land-Based' CHECK (ofw_category IN ('Land-Based', 'Sea-Based')),
                service_type VARCHAR(10) NOT NULL DEFAULT 'PA' CHECK (service_type IN ('PA', 'CASH')),
                is_priority SMALLINT NOT NULL DEFAULT 0,
                priority_type VARCHAR(30) NULL,
                priority_note VARCHAR(100) NULL,
                companion_count INT NOT NULL DEFAULT 0,
                counter_id INT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'waiting' CHECK (status IN ('waiting', 'serving', 'completed', 'cancelled')),
                called_count INT NOT NULL DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                called_at TIMESTAMP NULL,
                completed_at TIMESTAMP NULL
            );
            CREATE INDEX IF NOT EXISTS idx_queues_date_status ON queues (queue_date, status);
            CREATE INDEX IF NOT EXISTS idx_queues_counter ON queues (counter_id);
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS pacd_service_catalog (
                id SERIAL PRIMARY KEY,
                category VARCHAR(100) NOT NULL,
                service_name VARCHAR(255) NOT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                is_active SMALLINT NOT NULL DEFAULT 1
            );
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS pacd_client_services (
                id SERIAL PRIMARY KEY,
                queue_id INT NOT NULL,
                service_id INT NULL,
                service_category VARCHAR(100) NOT NULL,
                service_name VARCHAR(255) NOT NULL,
                action_type VARCHAR(20) NOT NULL DEFAULT 'Inquired' CHECK (action_type IN ('Inquired', 'Offered', 'Availed')),
                gender VARCHAR(10) NOT NULL DEFAULT 'Male' CHECK (gender IN ('Male', 'Female')),
                ofw_category VARCHAR(20) NOT NULL DEFAULT 'Land-Based' CHECK (ofw_category IN ('Land-Based', 'Sea-Based')),
                companion_count INT NOT NULL DEFAULT 0,
                counter_id INT NULL,
                duty_officer VARCHAR(100) NULL,
                remarks TEXT NULL,
                service_date DATE NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );
            CREATE INDEX IF NOT EXISTS idx_pcs_date_cat ON pacd_client_services (service_date, service_category);
            CREATE INDEX IF NOT EXISTS idx_pcs_queue ON pacd_client_services (queue_id);
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS settings (
                setting_key VARCHAR(100) PRIMARY KEY,
                setting_value TEXT NULL,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );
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
                duty_officer VARCHAR(150) NULL,
                current_queue_id INT NULL,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS system_events (
                id SERIAL PRIMARY KEY,
                counter_id INT NOT NULL,
                ticket_num INT NOT NULL,
                first_name VARCHAR(100) NOT NULL,
                event_type VARCHAR(20) NOT NULL CHECK (event_type IN ('called', 'recalled', 'reset')),
                service_type VARCHAR(10) NOT NULL DEFAULT 'PA' CHECK (service_type IN ('PA', 'CASH')),
                is_priority SMALLINT NOT NULL DEFAULT 0,
                priority_type VARCHAR(30) NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );
            CREATE INDEX IF NOT EXISTS idx_sysev_created ON system_events (created_at);
        ");

        // Initialize Counter 1, Counter 2, and Cash Counter records if missing
        $pdo->exec("
            INSERT INTO counters (id, name, current_queue_id) VALUES
            (1, 'Counter 1', NULL),
            (2, 'Counter 2', NULL),
            (3, 'Cash Counter', NULL)
            ON CONFLICT (id) DO NOTHING;
        ");

        // Duty Officers Catalog / Registry
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS duty_officers (
                id SERIAL PRIMARY KEY,
                name VARCHAR(150) NOT NULL UNIQUE,
                designation VARCHAR(150) NULL,
                is_active SMALLINT NOT NULL DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );
        ");

        // Administrator accounts (admin.php login)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS admin_users (
                id SERIAL PRIMARY KEY,
                username VARCHAR(100) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                full_name VARCHAR(150) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                last_login TIMESTAMP NULL
            );
        ");

        // Enable RLS on all tables so Supabase PostgREST anon/publishable key cannot read/write directly
        $pdo->exec("
            ALTER TABLE queues ENABLE ROW LEVEL SECURITY;
            ALTER TABLE pacd_service_catalog ENABLE ROW LEVEL SECURITY;
            ALTER TABLE pacd_client_services ENABLE ROW LEVEL SECURITY;
            ALTER TABLE settings ENABLE ROW LEVEL SECURITY;
            ALTER TABLE counters ENABLE ROW LEVEL SECURITY;
            ALTER TABLE system_events ENABLE ROW LEVEL SECURITY;
            ALTER TABLE duty_officers ENABLE ROW LEVEL SECURITY;
            ALTER TABLE admin_users ENABLE ROW LEVEL SECURITY;
        ");

        $doCount = (int)$pdo->query("SELECT COUNT(*) FROM duty_officers")->fetchColumn();
        if ($doCount === 0) {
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
            $ins = $pdo->prepare("INSERT INTO duty_officers (name, designation) VALUES (?, ?) ON CONFLICT (name) DO NOTHING");
            foreach ($defaults as $d) {
                $ins->execute($d);
            }
        }
        @file_put_contents($schemaFlagFile, date('c'));
    }
} catch (PDOException $e) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database initialization failed: ' . $e->getMessage()
    ]);
    exit;
}
