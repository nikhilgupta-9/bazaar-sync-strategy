<?php
// Pure PHP fallback fetcher for standalone shared hosting when Node API is unavailable.
// Fetches NSE India sector indices / equity indices and formats responses matching BazaarSync JSON contracts.

declare(strict_types=1);

function bs_http_get(string $url, array $headers = [], int $timeout = 10): array {
    $ch = curl_init($url);
    $defaultHeaders = [
        'Accept: application/json, text/plain, */*',
        'User-Agent: Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
    ];
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_HTTPHEADER => array_merge($defaultHeaders, $headers),
        CURLOPT_ENCODING => '',
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    return ['ok' => ($status >= 200 && $status < 300 && $body !== false), 'status' => $status, 'body' => $body ?: '', 'error' => $err];
}

function bs_nse_fetch_indices(): array {
    // Establish NSE cookie session first, then pull /api/allIndices
    $cookieFile = CACHE_DIR . '/nse_cookies.txt';
    if (!is_dir(CACHE_DIR)) {
        @mkdir(CACHE_DIR, 0755, true);
    }

    $warm = curl_init('https://www.nseindia.com');
    curl_setopt_array($warm, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 6,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_HTTPHEADER => ['User-Agent: Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)'],
    ]);
    curl_exec($warm);
    curl_close($warm);

    $ch = curl_init('https://www.nseindia.com/api/allIndices');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_ENCODING => '',
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Referer: https://www.nseindia.com/',
            'User-Agent: Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)',
        ],
    ]);
    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($status !== 200 || !$body) {
        return [];
    }
    $json = json_decode($body, true);
    return is_array($json['data'] ?? null) ? $json['data'] : [];
}

// --- Upstox-backed standalone PDH/PDL (previous Day/Week/Month High-Low) ---
// Node backend computes this from its own MySQL ohlcv_data, which shared
// hosting doesn't have. This recomputes the same PDH/PDL/PWH/PWL/PMH/PML
// levels (see server/controllers/equityController.js + server/utils/smcProMath.js)
// directly from Upstox's public historical-candle + market-quote APIs, so the
// page works standalone once UPSTOX_ACCESS_TOKEN is set — no Node server needed.

const BS_UPSTOX_INSTRUMENTS_URL = 'https://assets.upstox.com/market-quote/instruments/exchange/NSE.csv.gz';

const BS_PDHPDL_INDICES = [
    ['symbol' => 'NIFTY', 'key' => 'NSE_INDEX|Nifty 50', 'sector' => 'Broad Market'],
    ['symbol' => 'BANKNIFTY', 'key' => 'NSE_INDEX|Nifty Bank', 'sector' => 'Broad Market'],
    ['symbol' => 'FINNIFTY', 'key' => 'NSE_INDEX|Nifty Fin Service', 'sector' => 'Broad Market'],
    ['symbol' => 'MIDCPNIFTY', 'key' => 'NSE_INDEX|NIFTY MID SELECT', 'sector' => 'Broad Market'],
    ['symbol' => 'NIFTYNXT50', 'key' => 'NSE_INDEX|Nifty Next 50', 'sector' => 'Broad Market'],
    ['symbol' => 'SENSEX', 'key' => 'BSE_INDEX|SENSEX', 'sector' => 'Broad Market'],
    ['symbol' => 'BANKEX', 'key' => 'BSE_INDEX|BANKEX', 'sector' => 'Broad Market'],
];

// A curated, liquid F&O stock universe spanning major sectors — resolved to
// real Upstox instrument_keys dynamically (below), so no ISIN needs guessing.
const BS_PDHPDL_STOCKS = [
    'RELIANCE' => 'Energy', 'TCS' => 'IT', 'INFY' => 'IT', 'WIPRO' => 'IT', 'HCLTECH' => 'IT', 'TECHM' => 'IT',
    'HDFCBANK' => 'Banking', 'ICICIBANK' => 'Banking', 'KOTAKBANK' => 'Banking', 'AXISBANK' => 'Banking',
    'SBIN' => 'Banking', 'INDUSINDBK' => 'Banking', 'BANKBARODA' => 'Banking', 'PNB' => 'Banking', 'AUBANK' => 'Banking',
    'BAJFINANCE' => 'Financial Services', 'BAJAJFINSV' => 'Financial Services', 'HDFCLIFE' => 'Financial Services', 'SBILIFE' => 'Financial Services',
    'MARUTI' => 'Auto', 'TATAMOTORS' => 'Auto', 'M&M' => 'Auto', 'BAJAJ-AUTO' => 'Auto', 'EICHERMOT' => 'Auto', 'HEROMOTOCO' => 'Auto',
    'SUNPHARMA' => 'Pharma', 'DRREDDY' => 'Pharma', 'CIPLA' => 'Pharma', 'DIVISLAB' => 'Pharma', 'AUROPHARMA' => 'Pharma',
    'HINDUNILVR' => 'FMCG', 'ITC' => 'FMCG', 'NESTLEIND' => 'FMCG', 'BRITANNIA' => 'FMCG', 'TATACONSUM' => 'FMCG',
    'TATASTEEL' => 'Metal', 'HINDALCO' => 'Metal', 'JSWSTEEL' => 'Metal', 'COALINDIA' => 'Metal', 'VEDL' => 'Metal',
    'ONGC' => 'Energy', 'POWERGRID' => 'Energy', 'NTPC' => 'Energy', 'ADANIENT' => 'Energy', 'ADANIPORTS' => 'Infra',
    'LT' => 'Infra', 'ULTRACEMCO' => 'Infra', 'GRASIM' => 'Infra', 'BHARTIARTL' => 'Telecom', 'ASIANPAINT' => 'Consumer Durables',
    'TITAN' => 'Consumer Durables', 'DLF' => 'Realty', 'PIDILITIND' => 'Chemicals',
];

function bs_upstox_download_instruments(): ?string {
    $cachePath = CACHE_DIR . '/upstox_nse_instruments.csv';
    if (is_file($cachePath) && (time() - filemtime($cachePath)) < 24 * 3600) {
        return $cachePath;
    }
    $res = bs_http_get(BS_UPSTOX_INSTRUMENTS_URL, [], 20);
    if (!$res['ok'] || $res['body'] === '') {
        return is_file($cachePath) ? $cachePath : null; // serve stale cache rather than fail
    }
    $csv = @gzdecode($res['body']);
    if ($csv === false || $csv === '') {
        return is_file($cachePath) ? $cachePath : null;
    }
    if (!is_dir(CACHE_DIR)) @mkdir(CACHE_DIR, 0755, true);
    @file_put_contents($cachePath, $csv, LOCK_EX);
    return $cachePath;
}

/** symbol (uppercase) -> Upstox equity instrument_key, e.g. "RELIANCE" -> "NSE_EQ|INE002A01018" */
function bs_upstox_resolve_equity_keys(array $symbols): array {
    $wanted = array_flip(array_map('strtoupper', $symbols));
    $path = bs_upstox_download_instruments();
    if ($path === null) return [];

    $map = [];
    $fh = fopen($path, 'r');
    if ($fh === false) return [];
    $header = fgetcsv($fh);
    if ($header === false) { fclose($fh); return []; }
    $header = array_map(fn($h) => strtolower(trim((string) $h)), $header);
    $colKey = array_search('instrument_key', $header, true);
    $colSym = array_search('tradingsymbol', $header, true);
    $colType = array_search('instrument_type', $header, true);
    $colSeg = array_search('segment', $header, true);
    if ($colKey === false || $colSym === false) { fclose($fh); return []; }

    while (($row = fgetcsv($fh)) !== false) {
        $sym = strtoupper(trim((string) ($row[$colSym] ?? '')));
        if ($sym === '' || !isset($wanted[$sym])) continue;
        $type = $colType !== false ? strtoupper(trim((string) ($row[$colType] ?? ''))) : '';
        $seg = $colSeg !== false ? strtoupper(trim((string) ($row[$colSeg] ?? ''))) : '';
        if ($type !== '' && $type !== 'EQ' && $type !== 'EQUITY') continue;
        if ($seg !== '' && $seg !== 'NSE_EQ' && $seg !== 'NSE') continue;
        $key = trim((string) ($row[$colKey] ?? ''));
        if ($key !== '') $map[$sym] = $key;
    }
    fclose($fh);
    return $map;
}

/** Runs many GET requests concurrently. Returns [url => body] (body is '' on failure). */
function bs_curl_multi_get(array $urls, array $headers, int $timeout = 10, int $concurrency = 8): array {
    $results = array_fill_keys($urls, '');
    $mh = curl_multi_init();
    $handles = [];
    $queue = $urls;

    $spawn = function (string $url) use (&$handles, $mh, $headers, $timeout) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_HTTPHEADER => $headers,
        ]);
        curl_multi_add_handle($mh, $ch);
        $handles[(int) $ch] = ['ch' => $ch, 'url' => $url];
    };

    while ($queue && count($handles) < $concurrency) {
        $spawn(array_shift($queue));
    }

    do {
        $status = curl_multi_exec($mh, $active);
        while (($info = curl_multi_info_read($mh)) !== false) {
            $ch = $info['handle'];
            $id = (int) $ch;
            $meta = $handles[$id] ?? null;
            if ($meta) {
                $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $results[$meta['url']] = $code === 200 ? (string) curl_multi_getcontent($ch) : '';
                unset($handles[$id]);
            }
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
            if ($queue) {
                $spawn(array_shift($queue));
                $active = 1;
            }
        }
        if ($active) curl_multi_select($mh, 1.0);
    } while ($active || $queue);

    curl_multi_close($mh);
    return $results;
}

/** [instrumentKey => ['last_price'=>..,'change'=>..,'pChange'=>..]] via Upstox market-quote/quotes (batched). */
function bs_upstox_fetch_quotes(array $instrumentKeys, string $token): array {
    $out = [];
    $chunks = array_chunk($instrumentKeys, 100);
    $headers = ['Accept: application/json', "Authorization: Bearer $token"];
    foreach ($chunks as $chunk) {
        $url = 'https://api.upstox.com/v2/market-quote/quotes?instrument_key=' . implode(',', array_map('rawurlencode', $chunk));
        $res = bs_http_get($url, $headers, 8);
        if (!$res['ok'] || $res['body'] === '') continue;
        $json = json_decode($res['body'], true);
        $data = is_array($json['data'] ?? null) ? $json['data'] : [];
        foreach ($data as $q) {
            $tok = (string) ($q['instrument_token'] ?? '');
            if ($tok !== '') $out[$tok] = $q;
        }
    }
    return $out;
}

/** [instrumentKey => [['date'=>'Y-m-d','high'=>f,'low'=>f], ...]] via Upstox historical day candles (concurrent). */
function bs_upstox_fetch_day_history(array $instrumentKeys, string $token, int $lookbackDays = 45): array {
    $toDate = date('Y-m-d', strtotime('-1 day'));
    $fromDate = date('Y-m-d', strtotime("-{$lookbackDays} days"));
    $headers = ['Accept: application/json', "Authorization: Bearer $token"];
    $cacheSuffix = sha1($toDate . '|' . $lookbackDays);

    $urls = [];
    foreach ($instrumentKeys as $key) {
        $cacheFile = CACHE_DIR . '/upstox_hist_' . sha1($key . $cacheSuffix) . '.json';
        if (is_file($cacheFile) && (time() - filemtime($cacheFile)) < 4 * 3600) {
            continue; // served from per-key disk cache below
        }
        $urls[] = 'https://api.upstox.com/v2/historical-candle/' . rawurlencode($key) . "/day/$toDate/$fromDate";
    }

    $bodies = $urls ? bs_curl_multi_get($urls, $headers, 10, 8) : [];
    if (!is_dir(CACHE_DIR)) @mkdir(CACHE_DIR, 0755, true);

    $out = [];
    foreach ($instrumentKeys as $key) {
        $cacheFile = CACHE_DIR . '/upstox_hist_' . sha1($key . $cacheSuffix) . '.json';
        $url = 'https://api.upstox.com/v2/historical-candle/' . rawurlencode($key) . "/day/$toDate/$fromDate";
        $body = $bodies[$url] ?? null;

        if ($body) {
            $json = json_decode($body, true);
            $candles = is_array($json['data']['candles'] ?? null) ? $json['data']['candles'] : [];
            $bars = [];
            foreach ($candles as $c) {
                $bars[] = [
                    'date' => substr((string) ($c[0] ?? ''), 0, 10),
                    'high' => (float) ($c[2] ?? 0),
                    'low' => (float) ($c[3] ?? 0),
                    'close' => (float) ($c[4] ?? 0),
                ];
            }
            if ($bars) {
                @file_put_contents($cacheFile, json_encode($bars), LOCK_EX);
                $out[$key] = $bars;
                continue;
            }
        }
        if (is_file($cacheFile)) {
            $cached = json_decode((string) file_get_contents($cacheFile), true);
            if (is_array($cached)) $out[$key] = $cached;
        }
    }
    return $out;
}

/** % change from `price` vs. the close of the nearest bar at-or-before today - $daysBack. */
function bs_return_pct(array $bars, float $price, int $daysBack): float {
    if (!$bars) return 0.0;
    $cutoff = date('Y-m-d', strtotime("-{$daysBack} days"));
    $candidates = array_filter($bars, fn($b) => $b['date'] <= $cutoff);
    if (!$candidates) {
        usort($bars, fn($a, $b) => $a['date'] <=> $b['date']);
        $ref = $bars[0]['close'];
    } else {
        usort($candidates, fn($a, $b) => $b['date'] <=> $a['date']); // nearest first
        $ref = $candidates[0]['close'];
    }
    return $ref > 0 ? round((($price - $ref) / $ref) * 100, 2) : 0.0;
}

/** Ports server/utils/smcProMath.js's computeMultiTimeframeLevels for a single symbol's day bars. */
function bs_compute_multi_timeframe_levels(array $bars): array {
    if (!$bars) return [];
    usort($bars, fn($a, $b) => $a['date'] <=> $b['date']); // ascending

    $prevDayBar = end($bars);
    $prevDay = ['pdh' => $prevDayBar['high'], 'pdl' => $prevDayBar['low'], 'label' => $prevDayBar['date']];

    $mondayKey = function (string $d): string {
        $ts = strtotime($d);
        $dow = (int) date('N', $ts); // 1 (Mon) .. 7 (Sun)
        return date('Y-m-d', strtotime("-" . ($dow - 1) . " days", $ts));
    };
    $todayMonday = $mondayKey(date('Y-m-d'));
    $todayMonth = date('Y-m');

    $byWeek = [];
    $byMonth = [];
    foreach ($bars as $b) {
        $byWeek[$mondayKey($b['date'])][] = $b;
        $byMonth[substr($b['date'], 0, 7)][] = $b;
    }

    $pickPrevGroup = function (array $groups, string $currentKey) {
        $priorKeys = array_filter(array_keys($groups), fn($k) => $k < $currentKey);
        if ($priorKeys) {
            sort($priorKeys);
            return [end($priorKeys), $groups[end($priorKeys)]];
        }
        if (count($groups) >= 1) {
            $allKeys = array_keys($groups);
            sort($allKeys);
            $k = end($allKeys);
            return [$k, $groups[$k]];
        }
        return [null, []];
    };

    [$weekLabel, $weekBars] = $pickPrevGroup($byWeek, $todayMonday);
    [$monthLabel, $monthBars] = $pickPrevGroup($byMonth, $todayMonth);

    $agg = fn(array $group) => $group ? ['high' => max(array_column($group, 'high')), 'low' => min(array_column($group, 'low'))] : null;
    $w = $agg($weekBars);
    $m = $agg($monthBars);

    return [
        'prevDay' => $prevDay,
        'prevWeek' => $w ? ['pwh' => $w['high'], 'pwl' => $w['low'], 'label' => $weekLabel] : null,
        'prevMonth' => $m ? ['pmh' => $m['high'], 'pml' => $m['low'], 'label' => $monthLabel] : null,
    ];
}

function bs_standalone_fallback_pdhpdl(): ?array {
    $token = trim(UPSTOX_ACCESS_TOKEN);
    if ($token === '') return null; // nothing to do without a token — caller shows the setup error

    $stockKeys = bs_upstox_resolve_equity_keys(array_keys(BS_PDHPDL_STOCKS));

    $universe = [];
    foreach (BS_PDHPDL_INDICES as $idx) {
        $universe[] = ['symbol' => $idx['symbol'], 'key' => $idx['key'], 'sector' => $idx['sector'], 'type' => 'index', 'isFno' => false];
    }
    foreach (BS_PDHPDL_STOCKS as $sym => $sector) {
        if (!isset($stockKeys[$sym])) continue;
        $universe[] = ['symbol' => $sym, 'key' => $stockKeys[$sym], 'sector' => $sector, 'type' => 'stock', 'isFno' => true];
    }
    if (!$universe) return null;

    $allKeys = array_column($universe, 'key');
    $quotes = bs_upstox_fetch_quotes($allKeys, $token);
    $history = bs_upstox_fetch_day_history($allKeys, $token);

    $calcHighDist = fn($lvl, $price) => $lvl > 0 ? round((($lvl - $price) / $lvl) * 100, 2) : 0;
    $calcLowDist = fn($lvl, $price) => $lvl > 0 ? round((($price - $lvl) / $lvl) * 100, 2) : 0;

    $results = [];
    foreach ($universe as $u) {
        $q = $quotes[$u['key']] ?? null;
        $bars = $history[$u['key']] ?? [];
        if (!$q || $q['last_price'] === null || !$bars) continue;

        $mtf = bs_compute_multi_timeframe_levels($bars);
        $pdh = (float) ($mtf['prevDay']['pdh'] ?? 0);
        $pdl = (float) ($mtf['prevDay']['pdl'] ?? 0);
        if (!($pdh > 0) || !($pdl > 0)) continue;

        $pwh = (float) ($mtf['prevWeek']['pwh'] ?? $pdh);
        $pwl = (float) ($mtf['prevWeek']['pwl'] ?? $pdl);
        $pmh = (float) ($mtf['prevMonth']['pmh'] ?? $pwh);
        $pml = (float) ($mtf['prevMonth']['pml'] ?? $pwl);

        $price = (float) $q['last_price'];
        $close = (float) ($q['ohlc']['close'] ?? $price);
        $change = (float) ($q['net_change'] ?? ($price - $close));
        $pChange = $close > 0 ? round(($change / $close) * 100, 2) : 0;

        $results[] = [
            'symbol' => $u['symbol'],
            'name' => $u['symbol'],
            'type' => $u['type'],
            'sector' => $u['sector'],
            'isFno' => $u['isFno'],
            'prevTradeDate' => $mtf['prevDay']['label'] ?? null,
            'pdh' => round($pdh, 2), 'pdl' => round($pdl, 2),
            'distFromPdh' => $calcHighDist($pdh, $price), 'distFromPdl' => $calcLowDist($pdl, $price),
            'crossedAbovePdh' => $price > $pdh, 'crossedBelowPdl' => $price < $pdl,
            'pwh' => round($pwh, 2), 'pwl' => round($pwl, 2),
            'prevWeekLabel' => $mtf['prevWeek']['label'] ?? null,
            'distFromPwh' => $calcHighDist($pwh, $price), 'distFromPwl' => $calcLowDist($pwl, $price),
            'crossedAbovePwh' => $price > $pwh, 'crossedBelowPwl' => $price < $pwl,
            'pmh' => round($pmh, 2), 'pml' => round($pml, 2),
            'prevMonthLabel' => $mtf['prevMonth']['label'] ?? null,
            'distFromPmh' => $calcHighDist($pmh, $price), 'distFromPml' => $calcLowDist($pml, $price),
            'crossedAbovePmh' => $price > $pmh, 'crossedBelowPml' => $price < $pml,
            'price' => round($price, 2),
            'change' => round($change, 2),
            'pChange' => $pChange,
            'source' => 'upstox_standalone_php',
        ];
    }

    if (!$results) return null;

    return [
        'status' => 'success',
        'timestamp' => gmdate('c'),
        'latestDate' => $results[0]['prevTradeDate'] ?? null,
        'summary' => [
            'totalScanned' => count($results),
            'aboveHigh' => count(array_filter($results, fn($r) => $r['crossedAbovePdh'])),
            'belowLow' => count(array_filter($results, fn($r) => $r['crossedBelowPdl'])),
        ],
        'results' => $results,
    ];
}

// --- Upstox-backed standalone Profit Sectors / Profit Hunter ---
// NSE direct (bs_nse_fetch_indices) is blocked from most shared-hosting IPs
// (NSE's anti-bot/Cloudflare layer), which is why that path 502s even though
// it needs no token — confirmed by this returning [] from Hostinger. Upstox's
// documented API has no such IP blocking, so these two use the same
// token-backed path as PDH/PDL above instead.
const BS_SECTOR_INDEX_KEYS = [
    ['key' => 'NIFTY_50', 'label' => 'NIFTY 50', 'category' => 'Broad Market', 'upstox' => 'NSE_INDEX|Nifty 50'],
    ['key' => 'NIFTY_BANK', 'label' => 'NIFTY BANK', 'category' => 'Sectoral', 'upstox' => 'NSE_INDEX|Nifty Bank'],
    ['key' => 'NIFTY_IT', 'label' => 'NIFTY IT', 'category' => 'Sectoral', 'upstox' => 'NSE_INDEX|Nifty IT'],
    ['key' => 'NIFTY_AUTO', 'label' => 'NIFTY AUTO', 'category' => 'Sectoral', 'upstox' => 'NSE_INDEX|Nifty Auto'],
    ['key' => 'NIFTY_FMCG', 'label' => 'NIFTY FMCG', 'category' => 'Sectoral', 'upstox' => 'NSE_INDEX|Nifty FMCG'],
    ['key' => 'NIFTY_PHARMA', 'label' => 'NIFTY PHARMA', 'category' => 'Sectoral', 'upstox' => 'NSE_INDEX|Nifty Pharma'],
    ['key' => 'NIFTY_METAL', 'label' => 'NIFTY METAL', 'category' => 'Sectoral', 'upstox' => 'NSE_INDEX|Nifty Metal'],
    ['key' => 'NIFTY_REALTY', 'label' => 'NIFTY REALTY', 'category' => 'Sectoral', 'upstox' => 'NSE_INDEX|Nifty Realty'],
    ['key' => 'NIFTY_ENERGY', 'label' => 'NIFTY ENERGY', 'category' => 'Sectoral', 'upstox' => 'NSE_INDEX|Nifty Energy'],
    ['key' => 'NIFTY_FINANCIAL_SERVICES', 'label' => 'NIFTY FINANCIAL SERVICES', 'category' => 'Sectoral', 'upstox' => 'NSE_INDEX|Nifty Fin Service'],
    ['key' => 'NIFTY_MEDIA', 'label' => 'NIFTY MEDIA', 'category' => 'Sectoral', 'upstox' => 'NSE_INDEX|Nifty Media'],
    ['key' => 'NIFTY_PSU_BANK', 'label' => 'NIFTY PSU BANK', 'category' => 'Sectoral', 'upstox' => 'NSE_INDEX|Nifty PSU Bank'],
    ['key' => 'NIFTY_PVT_BANK', 'label' => 'NIFTY PVT BANK', 'category' => 'Sectoral', 'upstox' => 'NSE_INDEX|Nifty Pvt Bank'],
    ['key' => 'NIFTY_HEALTHCARE', 'label' => 'NIFTY HEALTHCARE', 'category' => 'Sectoral', 'upstox' => 'NSE_INDEX|NIFTY HEALTHCARE'],
    ['key' => 'NIFTY_CONSUMPTION', 'label' => 'NIFTY CONSUMPTION', 'category' => 'Thematic', 'upstox' => 'NSE_INDEX|Nifty Consumption'],
    ['key' => 'NIFTY_INFRA', 'label' => 'NIFTY INFRA', 'category' => 'Thematic', 'upstox' => 'NSE_INDEX|Nifty Infra'],
    ['key' => 'NIFTY_COMMODITIES', 'label' => 'NIFTY COMMODITIES', 'category' => 'Thematic', 'upstox' => 'NSE_INDEX|Nifty Commodities'],
    ['key' => 'NIFTY_OIL_GAS', 'label' => 'NIFTY OIL & GAS', 'category' => 'Sectoral', 'upstox' => 'NSE_INDEX|NIFTY OIL AND GAS'],
    ['key' => 'NIFTY_CONSR_DURBL', 'label' => 'NIFTY CONSR DURABLES', 'category' => 'Sectoral', 'upstox' => 'NSE_INDEX|NIFTY CONSR DURBL'],
    ['key' => 'SENSEX', 'label' => 'SENSEX', 'category' => 'Broad Market', 'upstox' => 'BSE_INDEX|SENSEX'],
    ['key' => 'NIFTY_MIDCAP_100', 'label' => 'NIFTY MIDCAP 100', 'category' => 'Broad Market', 'upstox' => 'NSE_INDEX|NIFTY MIDCAP 100'],
    ['key' => 'NIFTY_CHEMICALS', 'label' => 'NIFTY CHEMICALS', 'category' => 'Thematic', 'upstox' => 'NSE_INDEX|Nifty Chemicals'],
    ['key' => 'NIFTY_DEFENCE', 'label' => 'NIFTY DEFENCE', 'category' => 'Thematic', 'upstox' => 'NSE_INDEX|Nifty Ind Defence'],
    ['key' => 'NIFTY_CAPITAL_MRKT', 'label' => 'NIFTY CAPITAL MARKETS', 'category' => 'Thematic', 'upstox' => 'NSE_INDEX|Nifty Capital Mkt'],
    ['key' => 'NIFTY_SERVICES', 'label' => 'NIFTY SERVICES', 'category' => 'Sectoral', 'upstox' => 'NSE_INDEX|Nifty Serv Sector'],
];

/** Fetches live quote + 400d history for every sector index once. Shared by sector_performance + profit_hunter. */
function bs_upstox_sector_snapshot(string $token): array {
    $keys = array_column(BS_SECTOR_INDEX_KEYS, 'upstox');
    $quotes = bs_upstox_fetch_quotes($keys, $token);
    $history = bs_upstox_fetch_day_history($keys, $token, 400);
    return ['quotes' => $quotes, 'history' => $history];
}

function bs_standalone_fallback_sector_performance(): ?array {
    $token = trim(UPSTOX_ACCESS_TOKEN);
    if ($token === '') return null;

    $snap = bs_upstox_sector_snapshot($token);
    $sectors = [];
    foreach (BS_SECTOR_INDEX_KEYS as $s) {
        $q = $snap['quotes'][$s['upstox']] ?? null;
        $bars = $snap['history'][$s['upstox']] ?? [];
        if (!$q || $q['last_price'] === null) continue;

        $price = (float) $q['last_price'];
        $prevClose = (float) ($q['ohlc']['close'] ?? $price);
        $change = (float) ($q['net_change'] ?? ($price - $prevClose));
        $pChange = $prevClose > 0 ? round(($change / $prevClose) * 100, 2) : 0;

        $sectors[] = [
            'key' => $s['key'],
            'label' => $s['label'],
            'short' => $s['label'],
            'category' => $s['category'],
            'price' => round($price, 2),
            'change' => round($change, 2),
            'pChange' => $pChange,
            'tradeDate' => date('Y-m-d'),
            'isLive' => true,
            'returns' => [
                '1D' => $pChange,
                '1W' => $bars ? bs_return_pct($bars, $price, 7) : $pChange,
                '1M' => $bars ? bs_return_pct($bars, $price, 30) : $pChange,
                '3M' => $bars ? bs_return_pct($bars, $price, 90) : $pChange,
                '6M' => $bars ? bs_return_pct($bars, $price, 182) : $pChange,
                '1Y' => $bars ? bs_return_pct($bars, $price, 365) : $pChange,
            ],
            'source' => 'upstox_standalone_php',
        ];
    }

    if (!$sectors) return null;
    return [
        'status' => 'success',
        'mode' => 'live',
        'requestedDate' => '',
        'resolvedDate' => date('Y-m-d'),
        'availableDates' => [],
        'timestamp' => gmdate('c'),
        'sectors' => $sectors,
    ];
}

function bs_standalone_fallback_profit_hunter(): ?array {
    $token = trim(UPSTOX_ACCESS_TOKEN);
    if ($token === '') return null;

    $snap = bs_upstox_sector_snapshot($token);
    $calcHighDist = fn($lvl, $price) => $lvl > 0 ? round((($lvl - $price) / $lvl) * 100, 2) : 0;
    $calcLowDist = fn($lvl, $price) => $lvl > 0 ? round((($price - $lvl) / $lvl) * 100, 2) : 0;

    $sectors = [];
    foreach (BS_SECTOR_INDEX_KEYS as $s) {
        $q = $snap['quotes'][$s['upstox']] ?? null;
        $bars = $snap['history'][$s['upstox']] ?? [];
        if (!$q || $q['last_price'] === null || !$bars) continue;

        $mtf = bs_compute_multi_timeframe_levels($bars);
        $pdh = (float) ($mtf['prevDay']['pdh'] ?? 0);
        $pdl = (float) ($mtf['prevDay']['pdl'] ?? 0);
        if (!($pdh > 0) || !($pdl > 0)) continue;
        $pwh = (float) ($mtf['prevWeek']['pwh'] ?? $pdh);
        $pwl = (float) ($mtf['prevWeek']['pwl'] ?? $pdl);
        $pmh = (float) ($mtf['prevMonth']['pmh'] ?? $pwh);
        $pml = (float) ($mtf['prevMonth']['pml'] ?? $pwl);

        $price = (float) $q['last_price'];
        $prevClose = (float) ($q['ohlc']['close'] ?? $price);
        $change = (float) ($q['net_change'] ?? ($price - $prevClose));
        $pChange = $prevClose > 0 ? round(($change / $prevClose) * 100, 2) : 0;

        $sectors[] = [
            'id' => $s['key'],
            'symbol' => $s['key'],
            'label' => $s['label'],
            'shortName' => $s['label'],
            'category' => $s['category'],
            'price' => round($price, 2),
            'change' => round($change, 2),
            'pChange' => $pChange,
            'pdh' => round($pdh, 2), 'pdl' => round($pdl, 2),
            'distFromPdh' => $calcHighDist($pdh, $price), 'distFromPdl' => $calcLowDist($pdl, $price),
            'crossedAbovePdh' => $price > $pdh, 'crossedBelowPdl' => $price < $pdl,
            'pwh' => round($pwh, 2), 'pwl' => round($pwl, 2),
            'crossedAbovePwh' => $price > $pwh, 'crossedBelowPwl' => $price < $pwl,
            'pmh' => round($pmh, 2), 'pml' => round($pml, 2),
            'crossedAbovePmh' => $price > $pmh, 'crossedBelowPml' => $price < $pml,
            'constituents' => [],
        ];
    }

    if (!$sectors) return null;
    return [
        'status' => 'success',
        'timestamp' => gmdate('c'),
        'latestPrevDate' => date('Y-m-d', strtotime('-1 day')),
        'summary' => ['total' => count($sectors)],
        'sectors' => $sectors,
    ];
}

/** Best-effort constituent list for the "sector_stocks" drawer, matched from the curated PDH/PDL stock universe by category name. */
function bs_standalone_fallback_sector_stocks(string $sectorKeyOrLabel): ?array {
    $token = trim(UPSTOX_ACCESS_TOKEN);
    if ($token === '') return null;

    $needle = strtoupper(str_replace('_', ' ', $sectorKeyOrLabel));
    $matchedCategories = [];
    foreach (array_unique(array_values(BS_PDHPDL_STOCKS)) as $cat) {
        if (str_contains($needle, strtoupper($cat)) || str_contains(strtoupper($cat), $needle)) {
            $matchedCategories[] = $cat;
        }
    }
    if (!$matchedCategories) return ['status' => 'success', 'stocks' => []]; // no fuzzy match — empty, not an error

    $symbols = array_keys(array_filter(BS_PDHPDL_STOCKS, fn($cat) => in_array($cat, $matchedCategories, true)));
    $keyMap = bs_upstox_resolve_equity_keys($symbols);
    if (!$keyMap) return null;

    $quotes = bs_upstox_fetch_quotes(array_values($keyMap), $token);
    $history = bs_upstox_fetch_day_history(array_values($keyMap), $token);

    $stocks = [];
    foreach ($keyMap as $sym => $key) {
        $q = $quotes[$key] ?? null;
        if (!$q || $q['last_price'] === null) continue;
        $bars = $history[$key] ?? [];
        $mtf = $bars ? bs_compute_multi_timeframe_levels($bars) : [];
        $price = (float) $q['last_price'];
        $prevClose = (float) ($q['ohlc']['close'] ?? $price);
        $change = (float) ($q['net_change'] ?? ($price - $prevClose));

        $stocks[] = [
            'symbol' => $sym,
            'price' => round($price, 2),
            'change' => round($change, 2),
            'pChange' => $prevClose > 0 ? round(($change / $prevClose) * 100, 2) : 0,
            'pdh' => round((float) ($mtf['prevDay']['pdh'] ?? $price), 2),
            'pdl' => round((float) ($mtf['prevDay']['pdl'] ?? $price), 2),
        ];
    }

    return ['status' => 'success', 'stocks' => $stocks];
}

function bs_standalone_fallback(string $action, array $params): ?array {
    if (!ALLOW_DIRECT_NSE_FALLBACK) {
        return null;
    }

    if ($action === 'pdh' || $action === 'pdl') {
        return bs_standalone_fallback_pdhpdl();
    }

    if ($action === 'sector_stocks') {
        $sector = trim((string) ($params['sector'] ?? ''));
        return $sector !== '' ? bs_standalone_fallback_sector_stocks($sector) : null;
    }

    if ($action === 'sector_performance') {
        $viaUpstox = bs_standalone_fallback_sector_performance();
        if ($viaUpstox !== null) return $viaUpstox;
    }

    if ($action === 'profit_hunter') {
        $viaUpstox = bs_standalone_fallback_profit_hunter();
        if ($viaUpstox !== null) return $viaUpstox;
    }

    if ($action === 'sector_performance' || $action === 'profit_hunter') {
        // NSE-direct is blocked from most shared-hosting IPs (see note above) —
        // kept only as a last-resort second attempt when Upstox itself returned nothing.
        $indices = bs_nse_fetch_indices();
        if (empty($indices)) {
            return null;
        }
        $sectors = [];
        $phSectors = [];
        foreach ($indices as $row) {
            $name = (string) ($row['index'] ?? '');
            if ($name === '' || stripos($name, 'NIFTY') === false) continue;
            $last = (float) ($row['last'] ?? 0);
            $open = (float) ($row['open'] ?? $last);
            $high = (float) ($row['high'] ?? $last);
            $low = (float) ($row['low'] ?? $last);
            $prevClose = (float) ($row['previousClose'] ?? $last);
            $chg = round($last - $prevClose, 2);
            $pChg = (float) ($row['percentChange'] ?? ($prevClose > 0 ? round(($chg / $prevClose) * 100, 2) : 0));
            $key = strtoupper(str_replace([' ', '&'], ['_', ''], $name));

            $sectors[] = [
                'key' => $key,
                'label' => $name,
                'short' => $name,
                'category' => stripos($name, '50') !== false ? 'Broad Market' : 'Sectoral',
                'price' => $last,
                'open' => $open,
                'high' => $high,
                'low' => $low,
                'prevClose' => $prevClose,
                'change' => $chg,
                'pChange' => $pChg,
                'returns' => [
                    '1D' => $pChg,
                    '1W' => (float) ($row['perChange30d'] ?? $pChg),
                    '1M' => (float) ($row['perChange30d'] ?? $pChg),
                    '3M' => (float) ($row['perChange365d'] ?? $pChg),
                    '6M' => (float) ($row['perChange365d'] ?? $pChg),
                    '1Y' => (float) ($row['perChange365d'] ?? $pChg),
                ],
                'tradeDate' => date('Y-m-d'),
                'isLive' => true,
                'source' => 'nse_direct_php',
            ];

            $pdh = (float) ($row['yearHigh'] ?? $high);
            $pdl = (float) ($row['yearLow'] ?? $low);
            $phSectors[] = [
                'id' => $key,
                'symbol' => $key,
                'label' => $name,
                'shortName' => $name,
                'category' => 'Sectoral',
                'price' => $last,
                'change' => $chg,
                'pChange' => $pChg,
                'todayOpen' => $open,
                'todayHigh' => $high,
                'todayLow' => $low,
                'pdh' => $high,
                'pdl' => $low,
                'distFromPdh' => $high > 0 ? round((($high - $last) / $high) * 100, 2) : 0,
                'distFromPdl' => $low > 0 ? round((($last - $low) / $low) * 100, 2) : 0,
                'crossedAbovePdh' => $last >= $high,
                'crossedBelowPdl' => $last <= $low,
                'pwh' => $high,
                'pwl' => $low,
                'pmh' => $pdh,
                'pml' => $pdl,
                'constituents' => [],
            ];
            if (count($sectors) >= 25) break;
        }

        if ($action === 'profit_hunter') {
            return [
                'status' => 'success',
                'timestamp' => gmdate('c'),
                'latestPrevDate' => date('Y-m-d', strtotime('-1 day')),
                'summary' => ['total' => count($phSectors)],
                'sectors' => $phSectors,
            ];
        }

        return [
            'status' => 'success',
            'mode' => 'live',
            'requestedDate' => '',
            'resolvedDate' => date('Y-m-d'),
            'availableDates' => [],
            'timestamp' => gmdate('c'),
            'sectors' => $sectors,
        ];
    }

    if ($action === 'tv_search') {
        $q = strtoupper(trim((string) ($params['query'] ?? '')));
        $seeds = [
            ['symbol' => 'NIFTY', 'full_name' => 'NSE:NIFTY', 'description' => 'NIFTY 50', 'exchange' => 'NSE', 'ticker' => 'NIFTY', 'type' => 'index'],
            ['symbol' => 'BANKNIFTY', 'full_name' => 'NSE:BANKNIFTY', 'description' => 'NIFTY BANK', 'exchange' => 'NSE', 'ticker' => 'BANKNIFTY', 'type' => 'index'],
            ['symbol' => 'FINNIFTY', 'full_name' => 'NSE:FINNIFTY', 'description' => 'NIFTY FIN SERVICE', 'exchange' => 'NSE', 'ticker' => 'FINNIFTY', 'type' => 'index'],
            ['symbol' => 'SENSEX', 'full_name' => 'NSE:SENSEX', 'description' => 'BSE SENSEX', 'exchange' => 'NSE', 'ticker' => 'SENSEX', 'type' => 'index'],
            ['symbol' => 'RELIANCE', 'full_name' => 'NSE:RELIANCE', 'description' => 'Reliance Industries', 'exchange' => 'NSE', 'ticker' => 'RELIANCE', 'type' => 'stock'],
            ['symbol' => 'TCS', 'full_name' => 'NSE:TCS', 'description' => 'Tata Consultancy Services', 'exchange' => 'NSE', 'ticker' => 'TCS', 'type' => 'stock'],
            ['symbol' => 'HDFCBANK', 'full_name' => 'NSE:HDFCBANK', 'description' => 'HDFC Bank', 'exchange' => 'NSE', 'ticker' => 'HDFCBANK', 'type' => 'stock'],
            ['symbol' => 'INFY', 'full_name' => 'NSE:INFY', 'description' => 'Infosys', 'exchange' => 'NSE', 'ticker' => 'INFY', 'type' => 'stock'],
        ];
        if ($q === '') return $seeds;
        return array_values(array_filter($seeds, fn($s) => str_contains($s['symbol'], $q) || str_contains(strtoupper($s['description']), $q)));
    }

    return null;
}
