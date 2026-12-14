<?php
// Real-time AJAX JSON gateway for BazaarSync PHP Shared-Hosting Edition
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/nseFallback.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$action = trim((string) ($_GET['action'] ?? ''));

function proxy_endpoint(string $action, array $q): ?string {
    $base = rtrim(API_BASE_URL, '/');
    switch ($action) {
        case 'pdh':
            return $base . '/equity/prev-day-high-low?type=high';
        case 'pdl':
            return $base . '/equity/prev-day-high-low?type=low';
        case 'profit_hunter':
            return $base . '/equity/profit-hunter';
        case 'sector_stocks':
            $sec = rawurlencode(trim((string) ($q['sector'] ?? 'NIFTY_IT')));
            $date = trim((string) ($q['date'] ?? ''));
            return $base . "/equity/profit-hunter/{$sec}/stocks" . ($date !== '' ? '?date=' . rawurlencode($date) : '');
        case 'sector_performance':
            $tf = rawurlencode(trim((string) ($q['timeframe'] ?? '1D')));
            $date = trim((string) ($q['date'] ?? ''));
            return $base . "/equity/sector-performance?timeframe={$tf}" . ($date !== '' ? '&date=' . rawurlencode($date) : '');
        case 'candle_scanner':
            $pat = trim((string) ($q['pattern'] ?? ''));
            return $base . '/equity/candlestick-scanner' . ($pat !== '' ? '?pattern=' . rawurlencode($pat) : '');
        case 'epm':
            $sym = rawurlencode(strtoupper(trim((string) ($q['symbol'] ?? 'NIFTY'))));
            $exp = trim((string) ($q['expiry'] ?? ''));
            return $base . "/option-chain/{$sym}/epm" . ($exp !== '' ? '?expiry=' . rawurlencode($exp) : '');
        case 'epm_series':
            $sym = rawurlencode(strtoupper(trim((string) ($q['symbol'] ?? 'NIFTY'))));
            $strike = rawurlencode(trim((string) ($q['strike'] ?? '')));
            $right = rawurlencode(strtoupper(trim((string) ($q['right'] ?? 'CE'))));
            $exp = trim((string) ($q['expiry'] ?? ''));
            $qs = http_build_query(['strike' => $strike, 'right' => $right, 'expiry' => $exp]);
            return $base . "/option-chain/{$sym}/epm-series?{$qs}";
        case 'smc_chart':
            $sym = rawurlencode(strtoupper(trim((string) ($q['symbol'] ?? 'NIFTY'))));
            $tf = rawurlencode(trim((string) ($q['tf'] ?? '15m')));
            return $base . "/equity/smc-chart/{$sym}?tf={$tf}";
        case 'tv_search':
            $qs = http_build_query([
                'query' => (string) ($q['query'] ?? ''),
                'type' => (string) ($q['type'] ?? ''),
                'limit' => (string) ($q['limit'] ?? '40'),
            ]);
            return $base . "/tv/search?{$qs}";
        case 'option_chain':
            $sym = rawurlencode(strtoupper(trim((string) ($q['symbol'] ?? 'NIFTY'))));
            $exp = trim((string) ($q['expiry'] ?? ''));
            return $base . "/option-chain/{$sym}" . ($exp !== '' ? '?expiry=' . rawurlencode($exp) : '');
        case 'symbols':
            return $base . '/option-chain/symbols';
        default:
            return null;
    }
}

$targetUrl = proxy_endpoint($action, $_GET);
if ($targetUrl === null) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'error' => 'Unsupported action parameter']);
    exit;
}

if (!is_dir(CACHE_DIR)) {
    @mkdir(CACHE_DIR, 0755, true);
}

$cacheKey = sha1($targetUrl);
$cacheFile = CACHE_DIR . '/' . $cacheKey . '.json';
if (is_file($cacheFile) && (time() - filemtime($cacheFile)) <= CACHE_TTL_SEC) {
    $cached = file_get_contents($cacheFile);
    if ($cached !== false && $cached !== '') {
        echo $cached;
        exit;
    }
}

$res = bs_http_get($targetUrl, [], REQUEST_TIMEOUT_SEC);
if ($res['ok'] && $res['body'] !== '') {
    $decoded = json_decode($res['body'], true);
    if (is_array($decoded)) {
        @file_put_contents($cacheFile, $res['body'], LOCK_EX);
        echo $res['body'];
        exit;
    }
}

// Standalone Shared Hosting fallback
$fallback = bs_standalone_fallback($action, $_GET);
if (is_array($fallback)) {
    $encoded = json_encode($fallback);
    if ($encoded !== false) {
        @file_put_contents($cacheFile, $encoded, LOCK_EX);
        echo $encoded;
        exit;
    }
}

// Serve stale cache if upstream temporarily unavailable
if (is_file($cacheFile)) {
    $stale = file_get_contents($cacheFile);
    if ($stale !== false && $stale !== '') {
        echo $stale;
        exit;
    }
}

http_response_code(502);
echo json_encode([
    'status' => 'error',
    'error' => 'Live market upstream unreachable. Set API_BASE_URL or UPSTOX_ACCESS_TOKEN in config.php.',
    'upstreamStatus' => $res['status'],
]);
