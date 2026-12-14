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

function bs_standalone_fallback(string $action, array $params): ?array {
    if (!ALLOW_DIRECT_NSE_FALLBACK) {
        return null;
    }

    if ($action === 'sector_performance' || $action === 'profit_hunter') {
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
