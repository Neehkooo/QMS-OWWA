<?php
// config/env.php - Lightweight .env loader (no external dependencies)

if (!function_exists('qms_load_env')) {
    function qms_load_env(string $envPath): void {
        if (!is_file($envPath) || !is_readable($envPath)) {
            return;
        }

        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }

            $eqPos = strpos($trimmed, '=');
            if ($eqPos === false) {
                continue;
            }

            $key = trim(substr($trimmed, 0, $eqPos));
            $val = trim(substr($trimmed, $eqPos + 1));

            if ($key === '') {
                continue;
            }

            // Strip matching surrounding quotes
            if (strlen($val) >= 2) {
                $first = $val[0];
                $last = $val[strlen($val) - 1];
                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $val = substr($val, 1, -1);
                }
            }

            if (!array_key_exists($key, $_ENV)) {
                $_ENV[$key] = $val;
            }
            if (getenv($key) === false) {
                putenv("$key=$val");
            }
        }
    }
}

if (!function_exists('qms_env')) {
    function qms_env(string $key, ?string $default = null): ?string {
        if (array_key_exists($key, $_ENV)) {
            return (string)$_ENV[$key];
        }
        $val = getenv($key);
        return ($val !== false) ? (string)$val : $default;
    }
}
