<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$allowedPages = [
    'pdh' => ['file' => 'pages/pdh_pdl.php', 'title' => 'PDH (Prev Day High)', 'mode' => 'high'],
    'pdl' => ['file' => 'pages/pdh_pdl.php', 'title' => 'PDL (Prev Day Low)', 'mode' => 'low'],
    'profit-sectors' => ['file' => 'pages/profit_sectors.php', 'title' => 'Profit Sectors'],
    'profit-hunter' => ['file' => 'pages/profit_hunter.php', 'title' => 'Profit Hunter (25 Sectors)'],
    'candle-scanner' => ['file' => 'pages/candle_scanner.php', 'title' => 'Candlestick Scanner (12 Patterns)'],
    'epm' => ['file' => 'pages/epm.php', 'title' => 'Expected Move (EPM)'],
    'ai-chart' => ['file' => 'pages/ai_chart.php', 'title' => 'AI Chart Terminal'],
];

$requested = strtolower(trim((string) ($_GET['page'] ?? 'pdh')));
$activePage = array_key_exists($requested, $allowedPages) ? $requested : 'pdh';
$meta = $allowedPages[$activePage];
$pageTitle = $meta['title'];
$pdMode = $meta['mode'] ?? 'high';

require __DIR__ . '/includes/header.php';
require __DIR__ . '/' . $meta['file'];
require __DIR__ . '/includes/footer.php';
