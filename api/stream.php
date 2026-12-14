<?php
// Real-time Server-Sent Events (SSE) endpoint for PHP Shared Hosting.
// Pushes fresh JSON snapshots every 5s cleanly without requiring a custom WebSocket daemon.

declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/nseFallback.php';

@set_time_limit(25);
@ini_set('output_buffering', 'off');
@ini_set('zlib.output_compression', '0');

header('Content-Type: text/event-stream; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Connection: keep-alive');
header('X-Accel-Buffering: no');

$action = trim((string) ($_GET['action'] ?? 'sector_performance'));
$extra = $_GET;
unset($extra['action']);

function resolve_stream_url(string $action, array $q): ?string {
    $base = rtrim(API_BASE_URL, '/');
    return match ($action) {
        'pdh' => $base . '/equity/prev-day-high-low?type=high',
        'pdl' => $base . '/equity/prev-day-high-low?type=low',
        'profit_hunter' => $base . '/equity/profit-hunter',
        'sector_performance' => $base . '/equity/sector-performance?timeframe=' . rawurlencode((string) ($q['timeframe'] ?? '1D')),
        'candle_scanner' => $base . '/equity/candlestick-scanner',
        'epm' => $base . '/option-chain/' . rawurlencode(strtoupper((string) ($q['symbol'] ?? 'NIFTY'))) . '/epm'
            . (!empty($q['expiry']) ? '?expiry=' . rawurlencode((string) $q['expiry']) : ''),
        default => null,
    };
}

$url = resolve_stream_url($action, $extra);
if (!$url) {
    echo "event: error\ndata: " . json_encode(['error' => 'Invalid stream action']) . "\n\n";
    flush();
    exit;
}

echo "retry: 5000\n\n";
@ob_flush();
flush();

$start = time();
$lastHash = '';
while (time() - $start < 12 && !connection_aborted()) {
    $res = bs_http_get($url, [], 8);
    if ($res['ok'] && $res['body'] !== '') {
        $hash = md5($res['body']);
        if ($hash !== $lastHash) {
            $lastHash = $hash;
            echo "event: tick\ndata: " . $res['body'] . "\n\n";
        } else {
            echo "event: ping\ndata: {\"ts\":" . time() . "}\n\n";
        }
        @ob_flush();
        flush();
    }
    if (connection_aborted()) {
        break;
    }
    sleep(4);
}
