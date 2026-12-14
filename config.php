<?php
// BazaarSync — Standalone PHP Shared-Hosting Configuration
// Upload the entire `bazaar-sync-php` folder contents into your `public_html/` (or subfolder).

declare(strict_types=1);

// Minimal .env loader (no Composer dependency — plain shared-hosting friendly).
// Only sets a variable if it isn't already defined in the real server environment.
$envFile = __DIR__ . '/.env';
if (is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        $value = trim($value, "\"'");
        if ($key !== '' && getenv($key) === false) {
            putenv("$key=$value");
        }
    }
}

define('SITE_NAME', 'BazaarSync');
define('SITE_TAGLINE', 'Live Market Analytics · PHP Shared Hosting Edition');

// Primary live Node/Express API base (when hosted alongside or pointing to your API server).
// Example: 'https://api.yourdomain.com/api' or locally 'http://127.0.0.1:5001/api'
define('API_BASE_URL', getenv('BAZAAR_API_BASE_URL') ?: 'http://127.0.0.1:5001/api');

// Optional WebSocket URL for push ticks (leave empty '' to use PHP SSE + jQuery AJAX real-time updates)
define('WS_URL', getenv('BAZAAR_WS_URL') ?: '');

// Optional direct Upstox token for standalone shared-hosting queries when API_BASE_URL is unreachable
define('UPSTOX_ACCESS_TOKEN', getenv('UPSTOX_ACCESS_TOKEN') ?: '');

// Enable pure PHP NSE India live/bhavcopy fallback if API_BASE_URL is unavailable on shared hosting
define('ALLOW_DIRECT_NSE_FALLBACK', true);

// Real-time browser refresh interval in milliseconds (jQuery AJAX live polling)
define('REFRESH_INTERVAL_MS', 5000);

// File cache directory (keep writable: chmod 755 or 775 on shared hosting)
define('CACHE_DIR', __DIR__ . '/cache');
define('CACHE_TTL_SEC', 4);
define('REQUEST_TIMEOUT_SEC', 12);

date_default_timezone_set('Asia/Kolkata');
