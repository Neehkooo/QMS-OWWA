<?php
// Applies web/sql/qms_rpc.sql to the Supabase database defined in the project .env
// Usage: php web/sql/apply.php
$root = dirname(__DIR__, 2);
$envFile = $root . '/.env';
if (!is_file($envFile)) {
    fwrite(STDERR, "Missing .env in project root.\n");
    exit(1);
}

$env = [];
foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    $line = trim($line);
    if ($line === '' || str_starts_with($line, '#') || str_starts_with($line, '[')) continue;
    if (!str_contains($line, '=')) continue;
    [$k, $v] = explode('=', $line, 2);
    $env[trim($k)] = trim(trim($v), "\"'");
}

$host = $env['SUPABASE_DB_HOST'] ?? '';
$port = $env['SUPABASE_DB_PORT'] ?? '5432';
$name = $env['SUPABASE_DB_NAME'] ?? 'postgres';
$user = $env['SUPABASE_DB_USER'] ?? '';
$pass = $env['SUPABASE_DB_PASS'] ?? '';
$ssl  = $env['SUPABASE_DB_SSLMODE'] ?? 'require';

if ($host === '' || $user === '') {
    fwrite(STDERR, "SUPABASE_DB_* values are missing in .env\n");
    exit(1);
}
if (!extension_loaded('pdo_pgsql')) {
    fwrite(STDERR, "PHP extension pdo_pgsql is not enabled for this PHP binary.\n");
    exit(1);
}

$dsn = "pgsql:host={$host};port={$port};dbname={$name};sslmode={$ssl};connect_timeout=10";
$pdo = null;
try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_PERSISTENT => false,
    ]);
    $pdo->exec("SET TIME ZONE 'Asia/Manila'");
    $sql = file_get_contents(__DIR__ . '/qms_rpc.sql');
    if ($sql === false) {
        throw new RuntimeException('Could not read qms_rpc.sql');
    }
    $pdo->beginTransaction();
    $pdo->exec($sql);
    $pdo->commit();
    echo "OK: qms_rpc.sql applied to {$name} at {$host}\n";
} catch (Throwable $e) {
    if ($pdo && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'FAILED: ' . $e->getMessage() . "\n");
    exit(1);
}
