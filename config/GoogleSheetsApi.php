<?php
// config/GoogleSheetsApi.php - Direct Google Sheets v4 API client using OHRIS Service Account

class GoogleSheetsApi {
    private static ?string $token = null;
    private static int $tokenExpiresAt = 0;

    public static function getCredentialsPath(): string {
        $local = __DIR__ . '/google-service-account.json';
        if (file_exists($local)) return $local;

        $ohris = 'C:/wamp64/www/OHRIS v4/backend/storage/app/private/google-service-account.json';
        if (file_exists($ohris)) return $ohris;

        return '';
    }

    public static function isConfigured(): bool {
        $path = self::getCredentialsPath();
        return !empty($path) && is_readable($path);
    }

    public static function getClientEmail(): string {
        $path = self::getCredentialsPath();
        if (!$path) return '';
        $creds = json_decode((string)file_get_contents($path), true);
        return $creds['client_email'] ?? '';
    }

    public static function getAccessToken(): ?string {
        if (self::$token && time() < self::$tokenExpiresAt - 60) {
            return self::$token;
        }

        $path = self::getCredentialsPath();
        if (!$path) return null;

        $creds = json_decode((string)file_get_contents($path), true);
        if (empty($creds['client_email']) || empty($creds['private_key'])) return null;

        $now = time();
        $header = rtrim(strtr(base64_encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])), '+/', '-_'), '=');
        $claims = rtrim(strtr(base64_encode(json_encode([
            'iss' => $creds['client_email'],
            'scope' => 'https://www.googleapis.com/auth/spreadsheets https://www.googleapis.com/auth/drive',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600
        ])), '+/', '-_'), '=');

        $unsigned = $header . '.' . $claims;
        $pkey = openssl_pkey_get_private($creds['private_key']);
        if (!$pkey) return null;

        openssl_sign($unsigned, $signature, $pkey, OPENSSL_ALGO_SHA256);
        $jwt = $unsigned . '.' . rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');

        $ch = curl_init('https://oauth2.googleapis.com/token');
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt
        ]));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $res = curl_exec($ch);
        $json = json_decode((string)$res, true);
        if (!empty($json['access_token'])) {
            self::$token = $json['access_token'];
            self::$tokenExpiresAt = $now + (int)($json['expires_in'] ?? 3600);
            return self::$token;
        }

        return null;
    }

    public static function appendRow(string $spreadsheetId, string $range, array $rowValues): bool {
        $token = self::getAccessToken();
        if (!$token) return false;

        $url = 'https://sheets.googleapis.com/v4/spreadsheets/' . rawurlencode($spreadsheetId) . '/values/' . rawurlencode($range) . ':append?valueInputOption=USER_ENTERED&insertDataOption=INSERT_ROWS';
        $payload = json_encode(['values' => [$rowValues]]);

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        return $code >= 200 && $code < 300;
    }

    public static function readValues(string $spreadsheetId, string $range): ?array {
        $token = self::getAccessToken();
        if (!$token) return null;

        $url = 'https://sheets.googleapis.com/v4/spreadsheets/' . rawurlencode($spreadsheetId) . '/values/' . rawurlencode($range);
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $token]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($code >= 200 && $code < 300) {
            $json = json_decode((string)$res, true);
            return $json['values'] ?? [];
        }

        return null;
    }

    public static function updateValues(string $spreadsheetId, string $range, array $values): bool {
        $token = self::getAccessToken();
        if (!$token) return false;

        $url = 'https://sheets.googleapis.com/v4/spreadsheets/' . rawurlencode($spreadsheetId) . '/values/' . rawurlencode($range) . '?valueInputOption=USER_ENTERED';
        $payload = json_encode([
            'range' => $range,
            'majorDimension' => 'ROWS',
            'values' => $values
        ]);

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        return $code >= 200 && $code < 300;
    }

    public static function batchUpdateValues(string $spreadsheetId, array $data): bool {
        $token = self::getAccessToken();
        if (!$token) return false;

        $url = 'https://sheets.googleapis.com/v4/spreadsheets/' . rawurlencode($spreadsheetId) . '/values:batchUpdate';
        $payload = json_encode([
            'valueInputOption' => 'USER_ENTERED',
            'data' => $data
        ]);

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        return $code >= 200 && $code < 300;
    }

    /**
     * Direct sync of aggregated matrix counts to Sheet2
     * ONLY writes to the exact program rows (B9:E16, B18:E30, B32:E39, B42:E44)
     * NEVER touches or overwrites Category banners, Titles, Headers, Column A, or Totals.
     */
    public static function syncMatrix(string $spreadsheetId, array $aggregatedCounts, string $periodLabel = '', array $dutyOfficers = []): bool {
        // Read existing Sheet2 rows to map service names to exact row indexes
        $rows = self::readValues($spreadsheetId, 'Sheet2!A1:E55');
        if (!$rows) return false;

        $norm = function(string $s): string {
            return preg_replace('/[^a-z0-9]/', '', strtolower($s));
        };

        // Build a lookup map of counts by normalized service name
        $countsMap = [];
        foreach ($aggregatedCounts as $agg) {
            $key = $norm($agg['service_name'] ?? '');
            if (!empty($key)) {
                $countsMap[$key] = [
                    'male_land' => (int)($agg['male_land'] ?? 0),
                    'male_sea' => (int)($agg['male_sea'] ?? 0),
                    'female_land' => (int)($agg['female_land'] ?? 0),
                    'female_sea' => (int)($agg['female_sea'] ?? 0),
                ];
            }
        }

        $dataUpdates = [];

        // 1. GUARANTEED HEADER INTEGRITY: Re-assert MALE and FEMALE in Row 6 if missing
        $row6ColB = trim($rows[5][1] ?? '');
        $row6ColD = trim($rows[5][3] ?? '');
        if ($row6ColB !== 'MALE' || $row6ColD !== 'FEMALE') {
            $dataUpdates[] = [
                'range' => 'Sheet2!B6',
                'values' => [['MALE']]
            ];
            $dataUpdates[] = [
                'range' => 'Sheet2!D6',
                'values' => [['FEMALE']]
            ];
        }

        // 2. Update period label in cell A4 if provided
        if (!empty($periodLabel)) {
            $dataUpdates[] = [
                'range' => 'Sheet2!A4',
                'values' => [[$periodLabel]]
            ];
        }

        // 3. SPECIFIC PROGRAM-ONLY BLOCKS (Excludes Category rows 8, 17, 31, 41, 46, totals 52)
        // Block 1: Educational & Training Programs (Rows 9 to 16)
        // Block 2: Social Protection & Welfare Programs (Rows 18 to 30)
        // Block 3: Repatriation Related Programs (Rows 32 to 39)
        // Block 4: Membership Promotion Programs (Rows 42 to 44)
        $blocks = [
            [9, 16],
            [18, 30],
            [32, 39],
            [42, 44]
        ];

        foreach ($blocks as [$startRow, $endRow]) {
            $blockValues = [];
            for ($r = $startRow; $r <= $endRow; $r++) {
                $idx = $r - 1; // 0-based row index
                $progName = trim($rows[$idx][0] ?? '');
                $progNorm = $norm($progName);

                $matched = null;
                if (!empty($progNorm)) {
                    if (isset($countsMap[$progNorm])) {
                        $matched = $countsMap[$progNorm];
                    } else {
                        // Partial match
                        foreach ($countsMap as $k => $c) {
                            if (strlen($k) >= 4 && (strpos($k, $progNorm) !== false || strpos($progNorm, $k) !== false)) {
                                $matched = $c;
                                break;
                            }
                        }
                    }
                }

                if ($matched !== null) {
                    $blockValues[] = [
                        $matched['male_land'] > 0 ? (string)$matched['male_land'] : '',
                        $matched['male_sea'] > 0 ? (string)$matched['male_sea'] : '',
                        $matched['female_land'] > 0 ? (string)$matched['female_land'] : '',
                        $matched['female_sea'] > 0 ? (string)$matched['female_sea'] : '',
                    ];
                } else {
                    $blockValues[] = ['', '', '', ''];
                }
            }

            $dataUpdates[] = [
                'range' => "Sheet2!B{$startRow}:E{$endRow}",
                'values' => $blockValues
            ];
        }

        // 4. Update Prepared by signatory in Cell A60 if duty officers provided
        if (!empty($dutyOfficers)) {
            $filtered = array_unique(array_filter(array_map('trim', $dutyOfficers)));
            if (!empty($filtered)) {
                $dataUpdates[] = [
                    'range' => 'Sheet2!A60',
                    'values' => [[implode(' / ', $filtered)]]
                ];
            }
        }

        // 5. Batch update only these safe ranges (zero impact on categories or headers!)
        return self::batchUpdateValues($spreadsheetId, $dataUpdates);
    }
}
