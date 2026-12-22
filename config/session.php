<?php
// config/session.php - Hardened session start + same-origin (CSRF) check

if (!function_exists('qms_start_session')) {
    /**
     * Starts the PHP session with safer cookie settings:
     * HttpOnly (JavaScript cannot read the cookie), SameSite=Lax (another site
     * cannot post with this session), Secure when the page is served over HTTPS.
     */
    function qms_start_session(): void {
        if (session_status() !== PHP_SESSION_NONE) {
            return;
        }

        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
            || ((int)($_SERVER['SERVER_PORT'] ?? 80) === 443);

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => $https,
        ]);
        session_name('QMS_SESSID');
        session_start();
    }
}

if (!function_exists('qms_request_is_same_origin')) {
    /**
     * True when the request comes from this same site.
     * Blocks cross-site form posts (CSRF) on state-changing actions.
     * A request without Origin / Referer (curl, cron, kiosk tool) is allowed.
     */
    function qms_request_is_same_origin(): bool {
        $secFetchSite = strtolower((string)($_SERVER['HTTP_SEC_FETCH_SITE'] ?? ''));
        if ($secFetchSite === 'cross-site') {
            return false;
        }

        $source = $_SERVER['HTTP_ORIGIN'] ?? '';
        if ($source === '') {
            $source = $_SERVER['HTTP_REFERER'] ?? '';
        }
        if ($source === '') {
            return true;
        }

        $parts = parse_url($source);
        if (!$parts || empty($parts['host'])) {
            return false;
        }

        $sourceHost = strtolower($parts['host']);
        $myHost = strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
        $myName = strtolower((string)($_SERVER['SERVER_NAME'] ?? ''));

        return $sourceHost === $myHost || ($myName !== '' && $sourceHost === $myName);
    }
}
