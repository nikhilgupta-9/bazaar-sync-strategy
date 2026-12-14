<?php
if (!isset($activePage)) {
    $activePage = 'pdh';
}
$navItems = [
    ['id' => 'pdh', 'label' => 'PDH'],
    ['id' => 'pdl', 'label' => 'PDL'],
    ['id' => 'profit-sectors', 'label' => 'Profit Sectors'],
    ['id' => 'profit-hunter', 'label' => 'Profit Hunter'],
    ['id' => 'candle-scanner', 'label' => 'Candle Scanner'],
    ['id' => 'epm', 'label' => 'EPM'],
    ['id' => 'ai-chart', 'label' => 'AI Chart'],
];
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= htmlspecialchars($pageTitle ?? SITE_NAME) ?> — <?= htmlspecialchars(SITE_NAME) ?></title>
    <link rel="stylesheet" href="assets/css/app.css" />
    <script>
        (function () {
            try {
                var t = localStorage.getItem("bazaar_php_theme");
                if (t === "light" || t === "dark") {
                    document.documentElement.setAttribute("data-theme", t);
                }
            } catch (e) {}
        })();
        window.BAZAAR_CONFIG = {
            proxyUrl: "api/proxy.php",
            streamUrl: "api/stream.php",
            wsUrl: <?= json_encode(WS_URL) ?>,
            refreshMs: <?= (int) REFRESH_INTERVAL_MS ?>
        };
    </script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
    <script src="assets/js/realtime.js"></script>
</head>
<body>
<nav class="bs-nav">
    <div class="bs-nav-inner">
        <a href="index.php?page=pdh" class="bs-brand">
            <span class="bs-brand-mark">B</span>
            <span>Bazaar<b>Sync</b></span>
        </a>

        <div class="bs-links" role="navigation" aria-label="Main navigation">
            <?php foreach ($navItems as $item): ?>
                <a
                    href="index.php?page=<?= htmlspecialchars($item['id']) ?>"
                    class="bs-link <?= $activePage === $item['id'] ? 'active' : '' ?>"
                >
                    <?= htmlspecialchars($item['label']) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="bs-actions">
            <button type="button" id="bs-live-pill" class="bs-live-pill" title="Toggle live updates">
                <span id="bs-live-dot" class="bs-dot"></span>
                <span id="bs-live-text" class="mono">LIVE · 5s</span>
            </button>
            <button type="button" id="bs-theme-toggle" class="bs-btn bs-btn-xs" title="Switch Dark / Light theme">
                Theme
            </button>
        </div>
    </div>
</nav>

<main class="bs-container">
