<?php
$isLow = ($pdMode ?? 'high') === 'low';
$action = $isLow ? 'pdl' : 'pdh';
?>
<div class="bs-page-head">
    <div>
        <h1 class="bs-title">
            <?= $isLow ? 'Previous Day Low (PDL) Scanner' : 'Previous Day High (PDH) Scanner' ?>
            <span class="bs-badge badge-muted mono" id="pd-count-badge">0</span>
        </h1>
        <p class="bs-subtitle">
            Real-time Day (PDH/PDL), Week (PWH/PWL) &amp; Month (PMH/PML) levels · Click AI Chart to inspect in new tab
        </p>
    </div>
    <div class="bs-group">
        <a href="index.php?page=pdh" class="bs-btn <?= !$isLow ? 'bs-btn-primary' : '' ?>">PDH</a>
        <a href="index.php?page=pdl" class="bs-btn <?= $isLow ? 'bs-btn-primary' : '' ?>">PDL</a>
        <button type="button" id="pd-refresh-btn" class="bs-btn">Refresh</button>
    </div>
</div>

<div class="bs-card bs-toolbar">
    <div class="bs-group">
        <div class="bs-tabs" id="pd-horizon-tabs">
            <button type="button" class="bs-tab active" data-horizon="day">Day</button>
            <button type="button" class="bs-tab" data-horizon="week">Week</button>
            <button type="button" class="bs-tab" data-horizon="month">Month</button>
        </div>

        <div class="bs-tabs" id="pd-status-tabs">
            <button type="button" class="bs-tab active" data-status="all">All</button>
            <button type="button" class="bs-tab" data-status="crossed"><?= $isLow ? 'Crossed Below' : 'Crossed Above' ?></button>
            <button type="button" class="bs-tab" data-status="near">Near (≤2%)</button>
        </div>
    </div>

    <div class="bs-group">
        <input type="text" id="pd-search" class="bs-input" placeholder="Search symbol or sector…" style="min-width: 170px;" />

        <div class="bs-select-wrap" id="pd-universe-wrap" data-value="all">
            <button type="button" class="bs-select-trigger">
                <span class="bs-select-label">All Universe</span> <span>▾</span>
            </button>
            <div class="bs-select-menu">
                <button type="button" class="bs-select-item selected" data-value="all">All Universe</button>
                <button type="button" class="bs-select-item" data-value="fno">F&amp;O Stocks</button>
                <button type="button" class="bs-select-item" data-value="indices">Indices</button>
            </div>
        </div>

        <div class="bs-select-wrap" id="pd-sector-wrap" data-value="all">
            <button type="button" class="bs-select-trigger">
                <span class="bs-select-label">All Sectors</span> <span>▾</span>
            </button>
            <div class="bs-select-menu" id="pd-sector-menu">
                <button type="button" class="bs-select-item selected" data-value="all">All Sectors</button>
            </div>
        </div>
    </div>
</div>

<div class="bs-card bs-desktop-only">
    <div class="bs-table-wrap">
        <table class="bs-table">
            <thead>
                <tr>
                    <th data-sort="symbol">Stock / Sector</th>
                    <th class="num" data-sort="price">LTP</th>
                    <th class="num" data-sort="pChange">% Chg</th>
                    <th class="num" id="pd-level-th" data-sort="level"><?= $isLow ? 'PDL' : 'PDH' ?></th>
                    <th class="num" data-sort="dist">Dist %</th>
                    <th>Status</th>
                    <th class="num">AI Chart</th>
                </tr>
            </thead>
            <tbody id="pd-table-body">
                <tr><td colspan="7" class="muted" style="text-align:center;padding:30px;">Loading real-time levels…</td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="bs-mobile-list" id="pd-mobile-list"></div>

<script>
$(function () {
    const IS_LOW = <?= $isLow ? 'true' : 'false' ?>;
    const ACTION = <?= json_encode($action) ?>;

    let rawRows = [];
    let horizon = "day";
    let statusFilter = "all";
    let universeFilter = "all";
    let sectorFilter = "all";
    let query = "";
    let sortKey = "dist";
    let sortDir = "asc";

    function levelMeta(r) {
        if (horizon === "week") {
            return IS_LOW
                ? { lvl: r.pwl, dist: r.distFromPwl, crossed: r.crossedBelowPwl, name: "PWL" }
                : { lvl: r.pwh, dist: r.distFromPwh, crossed: r.crossedAbovePwh, name: "PWH" };
        }
        if (horizon === "month") {
            return IS_LOW
                ? { lvl: r.pml, dist: r.distFromPml, crossed: r.crossedBelowPml, name: "PML" }
                : { lvl: r.pmh, dist: r.distFromPmh, crossed: r.crossedAbovePmh, name: "PMH" };
        }
        return IS_LOW
            ? { lvl: r.pdl, dist: r.distFromPdl, crossed: r.crossedBelowPdl, name: "PDL" }
            : { lvl: r.pdh, dist: r.distFromPdh, crossed: r.crossedAbovePdh, name: "PDH" };
    }

    function populateSectors(rows) {
        const sectors = {};
        rows.forEach(function (r) {
            const s = r.sector || "Equities";
            sectors[s] = (sectors[s] || 0) + 1;
        });
        const sorted = Object.keys(sectors).sort();
        const $menu = $("#pd-sector-menu");
        let html = '<button type="button" class="bs-select-item' + (sectorFilter === "all" ? " selected" : "") + '" data-value="all">All Sectors</button>';
        sorted.forEach(function (s) {
            html += '<button type="button" class="bs-select-item' + (sectorFilter === s ? " selected" : "") + '" data-value="' + BazaarSync.esc(s) + '">' + BazaarSync.esc(s) + " (" + sectors[s] + ")</button>";
        });
        $menu.html(html);
    }

    function render() {
        const q = query.trim().toLowerCase();
        const list = rawRows.filter(function (r) {
            if (universeFilter === "fno" && !r.isFno) return false;
            if (universeFilter === "indices" && r.type !== "index") return false;
            if (sectorFilter !== "all" && r.sector !== sectorFilter) return false;
            if (q && r.symbol.toLowerCase().indexOf(q) === -1 && String(r.sector || "").toLowerCase().indexOf(q) === -1) return false;

            const lm = levelMeta(r);
            if (statusFilter === "crossed" && !lm.crossed) return false;
            if (statusFilter === "near" && !(Number(lm.dist) >= 0 && Number(lm.dist) <= 2)) return false;
            return true;
        });

        list.sort(function (a, b) {
            const lmA = levelMeta(a), lmB = levelMeta(b);
            let va, vb;
            if (sortKey === "symbol") {
                return sortDir === "asc" ? a.symbol.localeCompare(b.symbol) : b.symbol.localeCompare(a.symbol);
            }
            if (sortKey === "level") { va = Number(lmA.lvl) || 0; vb = Number(lmB.lvl) || 0; }
            else if (sortKey === "dist") { va = Number(lmA.dist ?? 999); vb = Number(lmB.dist ?? 999); }
            else { va = Number(a[sortKey]) || 0; vb = Number(b[sortKey]) || 0; }
            return sortDir === "asc" ? va - vb : vb - va;
        });

        $("#pd-count-badge").text(list.length);
        $("#pd-level-th").text(horizon === "week" ? (IS_LOW ? "PWL" : "PWH") : horizon === "month" ? (IS_LOW ? "PML" : "PMH") : (IS_LOW ? "PDL" : "PDH"));

        if (!list.length) {
            $("#pd-table-body").html('<tr><td colspan="7" class="muted" style="text-align:center;padding:30px;">No stocks match your filter.</td></tr>');
            $("#pd-mobile-list").html('<div class="bs-card muted" style="padding:24px;text-align:center;">No stocks match your filter.</div>');
            return;
        }

        const shown = list.slice(0, 150);
        let tHtml = "";
        let mHtml = "";
        shown.forEach(function (r) {
            const lm = levelMeta(r);
            const pchg = Number(r.pChange) || 0;
            const chgCls = pchg >= 0 ? "up" : "down";
            const statusHtml = lm.crossed
                ? '<span class="bs-badge ' + (IS_LOW ? "badge-down" : "badge-up") + '">' + (IS_LOW ? "Breakdown" : "Breakout") + "</span>"
                : '<span class="bs-badge badge-muted">Watching</span>';
            const chartHref = BazaarSync.aiChartUrl(r.symbol, IS_LOW ? "low" : "high");

            tHtml += "<tr>" +
                '<td><div style="display:flex;align-items:center;gap:8px;">' + BazaarSync.logoHtml(r.symbol) +
                '<div><strong>' + BazaarSync.esc(r.symbol) + '</strong><div class="subtle" style="font-size:11px;">' + BazaarSync.esc(r.sector || "Equities") + "</div></div></div></td>" +
                '<td class="num"><strong>₹' + BazaarSync.fmtPrice(r.price) + "</strong></td>" +
                '<td class="num ' + chgCls + '"><strong>' + BazaarSync.fmtPct(pchg) + "</strong></td>" +
                '<td class="num">₹' + BazaarSync.fmtPrice(lm.lvl) + "</td>" +
                '<td class="num">' + (lm.dist != null ? Number(lm.dist).toFixed(2) + "%" : "—") + "</td>" +
                "<td>" + statusHtml + "</td>" +
                '<td class="num"><a href="' + chartHref + '" target="_blank" rel="noopener" class="bs-btn bs-btn-xs">AI Chart ↗</a></td>' +
                "</tr>";

            mHtml += '<div class="bs-mobile-card">' +
                '<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">' +
                '<div style="display:flex;align-items:center;gap:8px;min-width:0;">' + BazaarSync.logoHtml(r.symbol) +
                '<div><strong>' + BazaarSync.esc(r.symbol) + '</strong><div class="subtle" style="font-size:11px;">' + BazaarSync.esc(r.sector || "") + "</div></div></div>" +
                '<div style="text-align:right;" class="mono"><strong>₹' + BazaarSync.fmtPrice(r.price) + '</strong><div class="' + chgCls + '" style="font-size:11px;font-weight:700;">' + BazaarSync.fmtPct(pchg) + "</div></div></div>" +
                '<div style="display:flex;align-items:center;justify-content:space-between;font-size:11px;">' +
                '<span class="mono muted">' + lm.name + ": ₹" + BazaarSync.fmtPrice(lm.lvl) + " (" + (lm.dist != null ? Number(lm.dist).toFixed(2) + "%" : "—") + ")</span>" +
                '<div style="display:flex;align-items:center;gap:6px;">' + statusHtml + '<a href="' + chartHref + '" target="_blank" rel="noopener" class="bs-btn bs-btn-xs bs-btn-primary">AI Chart ↗</a></div></div>' +
                "</div>";
        });
        $("#pd-table-body").html(tHtml);
        $("#pd-mobile-list").html(mHtml);
    }

    $("#pd-horizon-tabs .bs-tab").on("click", function () {
        $("#pd-horizon-tabs .bs-tab").removeClass("active");
        $(this).addClass("active");
        horizon = $(this).data("horizon");
        render();
    });

    $("#pd-status-tabs .bs-tab").on("click", function () {
        $("#pd-status-tabs .bs-tab").removeClass("active");
        $(this).addClass("active");
        statusFilter = $(this).data("status");
        render();
    });

    $("#pd-search").on("input", function () {
        query = $(this).val();
        render();
    });

    $("#pd-universe-wrap").on("bs:change", function (_e, val) {
        universeFilter = val;
        render();
    });

    $("#pd-sector-wrap").on("bs:change", function (_e, val) {
        sectorFilter = val;
        render();
    });

    $("th[data-sort]").on("click", function () {
        const k = $(this).data("sort");
        if (sortKey === k) sortDir = sortDir === "asc" ? "desc" : "asc";
        else { sortKey = k; sortDir = k === "symbol" ? "asc" : "asc"; }
        render();
    });

    const rt = BazaarSync.startRealtime({
        action: ACTION,
        enableSse: true,
        onData: function (res) {
            rawRows = res?.results || [];
            populateSectors(rawRows);
            render();
        },
        onError: function (msg) {
            $("#pd-table-body").html('<tr><td colspan="7" class="down" style="text-align:center;padding:24px;">' + BazaarSync.esc(msg) + "</td></tr>");
        },
    });

    $("#pd-refresh-btn").on("click", function () {
        rt.refreshNow();
    });
});
</script>
