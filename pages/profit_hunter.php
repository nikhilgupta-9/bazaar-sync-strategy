<div class="bs-page-head">
    <div>
        <h1 class="bs-title">
            Profit Hunter (25 Sectors)
            <span class="bs-badge badge-muted mono" id="ph-count-badge">0</span>
        </h1>
        <p class="bs-subtitle">
            Sector-level Day (PDH/PDL), Week (PWH/PWL) &amp; Month (PMH/PML) analysis · Click a sector to view stocks
        </p>
    </div>
    <button type="button" id="ph-refresh-btn" class="bs-btn">Refresh</button>
</div>

<div class="bs-card bs-toolbar">
    <div class="bs-group">
        <div class="bs-tabs" id="ph-horizon-tabs">
            <button type="button" class="bs-tab active" data-horizon="day">Day</button>
            <button type="button" class="bs-tab" data-horizon="week">Week</button>
            <button type="button" class="bs-tab" data-horizon="month">Month</button>
        </div>
        <div class="bs-tabs" id="ph-status-tabs">
            <button type="button" class="bs-tab active" data-status="all">All</button>
            <button type="button" class="bs-tab" data-status="above">Above High</button>
            <button type="button" class="bs-tab" data-status="below">Below Low</button>
        </div>
    </div>
    <div class="bs-group">
        <input type="text" id="ph-search" class="bs-input" placeholder="Search sector…" />
        <div class="bs-select-wrap" id="ph-cat-wrap" data-value="all">
            <button type="button" class="bs-select-trigger">
                <span class="bs-select-label">All Categories</span> <span>▾</span>
            </button>
            <div class="bs-select-menu" id="ph-cat-menu">
                <button type="button" class="bs-select-item selected" data-value="all">All Categories</button>
            </div>
        </div>
    </div>
</div>

<div class="bs-card bs-desktop-only">
    <div class="bs-table-wrap">
        <table class="bs-table">
            <thead>
                <tr>
                    <th>Sector</th>
                    <th class="num">LTP</th>
                    <th class="num">% Chg</th>
                    <th class="num" id="ph-h-th">PDH</th>
                    <th class="num" id="ph-l-th">PDL</th>
                    <th>Signal</th>
                    <th class="num">AI Chart</th>
                </tr>
            </thead>
            <tbody id="ph-table-body">
                <tr><td colspan="7" class="muted" style="text-align:center;padding:30px;">Loading Profit Hunter sectors…</td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="bs-mobile-list" id="ph-mobile-list"></div>

<div class="bs-drawer-backdrop" id="ph-drawer">
    <div class="bs-drawer">
        <div class="bs-drawer-head">
            <div>
                <h2 style="margin:0;font-size:16px;font-weight:800;" id="ph-drawer-title">Sector Stocks</h2>
                <div class="subtle" style="font-size:11px;">Sector constituent breakdown</div>
            </div>
            <div class="bs-group">
                <a href="#" target="_blank" rel="noopener" id="ph-drawer-chart" class="bs-btn bs-btn-primary bs-btn-xs">AI Chart ↗</a>
                <button type="button" id="ph-drawer-close" class="bs-btn bs-btn-xs">Close</button>
            </div>
        </div>
        <div class="bs-drawer-body" id="ph-drawer-body"></div>
    </div>
</div>

<script>
$(function () {
    let sectors = [];
    let horizon = "day";
    let statusFilter = "all";
    let categoryFilter = "all";
    let query = "";

    function getLevels(s) {
        if (horizon === "week") return { h: s.pwh, l: s.pwl, above: s.crossedAbovePwh, below: s.crossedBelowPwl, hName: "PWH", lName: "PWL" };
        if (horizon === "month") return { h: s.pmh, l: s.pml, above: s.crossedAbovePmh, below: s.crossedBelowPml, hName: "PMH", lName: "PML" };
        return { h: s.pdh, l: s.pdl, above: s.crossedAbovePdh, below: s.crossedBelowPdl, hName: "PDH", lName: "PDL" };
    }

    function render() {
        const q = query.trim().toLowerCase();
        const list = sectors.filter(function (s) {
            if (categoryFilter !== "all" && s.category !== categoryFilter) return false;
            if (q && String(s.label || "").toLowerCase().indexOf(q) === -1) return false;
            const lv = getLevels(s);
            if (statusFilter === "above" && !lv.above) return false;
            if (statusFilter === "below" && !lv.below) return false;
            return true;
        });

        $("#ph-count-badge").text(list.length);
        $("#ph-h-th").text(horizon === "week" ? "PWH" : horizon === "month" ? "PMH" : "PDH");
        $("#ph-l-th").text(horizon === "week" ? "PWL" : horizon === "month" ? "PML" : "PDL");

        if (!list.length) {
            $("#ph-table-body").html('<tr><td colspan="7" class="muted" style="text-align:center;padding:24px;">No sectors match filter.</td></tr>');
            $("#ph-mobile-list").html("");
            return;
        }

        let tHtml = "", mHtml = "";
        list.forEach(function (s) {
            const lv = getLevels(s);
            const pchg = Number(s.pChange) || 0;
            const badge = lv.above
                ? '<span class="bs-badge badge-up">Crossed ' + lv.hName + "</span>"
                : lv.below
                ? '<span class="bs-badge badge-down">Crossed ' + lv.lName + "</span>"
                : '<span class="bs-badge badge-muted">Inside Range</span>';
            const chartHref = BazaarSync.aiChartUrl(s.id || s.symbol);

            tHtml += '<tr class="ph-row" data-id="' + BazaarSync.esc(s.id) + '" data-label="' + BazaarSync.esc(s.label) + '" style="cursor:pointer;">' +
                '<td><strong>' + BazaarSync.esc(s.label) + '</strong><div class="subtle" style="font-size:11px;">' + BazaarSync.esc(s.category) + "</div></td>" +
                '<td class="num"><strong>' + BazaarSync.fmtPrice(s.price) + "</strong></td>" +
                '<td class="num ' + (pchg >= 0 ? "up" : "down") + '"><strong>' + BazaarSync.fmtPct(pchg) + "</strong></td>" +
                '<td class="num">' + BazaarSync.fmtPrice(lv.h) + "</td>" +
                '<td class="num">' + BazaarSync.fmtPrice(lv.l) + "</td>" +
                "<td>" + badge + "</td>" +
                '<td class="num"><a href="' + chartHref + '" target="_blank" rel="noopener" class="bs-btn bs-btn-xs bs-btn-primary" onclick="event.stopPropagation()">AI Chart ↗</a></td>' +
                "</tr>";

            mHtml += '<div class="bs-mobile-card ph-row" data-id="' + BazaarSync.esc(s.id) + '" data-label="' + BazaarSync.esc(s.label) + '" style="cursor:pointer;">' +
                '<div style="display:flex;justify-content:space-between;align-items:center;">' +
                '<div><strong>' + BazaarSync.esc(s.label) + '</strong><div class="subtle" style="font-size:11px;">' + BazaarSync.esc(s.category) + "</div></div>" +
                '<div class="mono" style="text-align:right;"><strong>' + BazaarSync.fmtPrice(s.price) + '</strong><div class="' + (pchg >= 0 ? "up" : "down") + '" style="font-size:11px;font-weight:700;">' + BazaarSync.fmtPct(pchg) + "</div></div></div>" +
                '<div style="display:flex;justify-content:space-between;align-items:center;font-size:11px;">' +
                '<span class="mono muted">' + lv.hName + " " + BazaarSync.fmtPrice(lv.h) + " / " + lv.lName + " " + BazaarSync.fmtPrice(lv.l) + "</span>" +
                '<div style="display:flex;gap:6px;align-items:center;">' + badge + '<a href="' + chartHref + '" target="_blank" rel="noopener" class="bs-btn bs-btn-xs bs-btn-primary" onclick="event.stopPropagation()">AI Chart ↗</a></div></div>' +
                "</div>";
        });
        $("#ph-table-body").html(tHtml);
        $("#ph-mobile-list").html(mHtml);
    }

    $(document).on("click", ".ph-row", function () {
        const id = $(this).data("id");
        const label = $(this).data("label");
        $("#ph-drawer-title").text(label);
        $("#ph-drawer-chart").attr("href", BazaarSync.aiChartUrl(id));
        $("#ph-drawer-body").html('<div class="muted" style="text-align:center;padding:30px;">Loading sector stocks…</div>');
        $("#ph-drawer").addClass("open");
        BazaarSync.fetchApi("sector_stocks", { sector: id }, function (res) {
            const stocks = res?.stocks || [];
            if (!stocks.length) {
                $("#ph-drawer-body").html('<div class="muted" style="text-align:center;padding:30px;">No stocks found.</div>');
                return;
            }
            let html = "";
            stocks.forEach(function (st) {
                const p = Number(st.pChange) || 0;
                html += '<div style="display:flex;align-items:center;justify-content:space-between;padding:9px 0;border-bottom:1px solid var(--border-line);">' +
                    '<div style="display:flex;align-items:center;gap:9px;">' + BazaarSync.logoHtml(st.symbol) +
                    '<div><strong>' + BazaarSync.esc(st.symbol) + '</strong><div class="subtle mono" style="font-size:11px;">PDH ₹' + BazaarSync.fmtPrice(st.pdh) + " / PDL ₹" + BazaarSync.fmtPrice(st.pdl) + "</div></div></div>" +
                    '<div style="display:flex;align-items:center;gap:8px;">' +
                    '<div class="mono" style="text-align:right;"><strong>₹' + BazaarSync.fmtPrice(st.price) + '</strong><div class="' + (p >= 0 ? "up" : "down") + '" style="font-size:11px;font-weight:700;">' + BazaarSync.fmtPct(p) + "</div></div>" +
                    '<a href="' + BazaarSync.aiChartUrl(st.symbol) + '" target="_blank" rel="noopener" class="bs-btn bs-btn-xs">AI Chart ↗</a>' +
                    "</div></div>";
            });
            $("#ph-drawer-body").html(html);
        });
    });

    $("#ph-drawer-close").on("click", function () { $("#ph-drawer").removeClass("open"); });
    $("#ph-drawer").on("click", function (e) { if (e.target === this) $(this).removeClass("open"); });

    $("#ph-horizon-tabs .bs-tab").on("click", function () { $("#ph-horizon-tabs .bs-tab").removeClass("active"); $(this).addClass("active"); horizon = $(this).data("horizon"); render(); });
    $("#ph-status-tabs .bs-tab").on("click", function () { $("#ph-status-tabs .bs-tab").removeClass("active"); $(this).addClass("active"); statusFilter = $(this).data("status"); render(); });
    $("#ph-search").on("input", function () { query = $(this).val(); render(); });
    $("#ph-cat-wrap").on("bs:change", function (_e, val) { categoryFilter = val; render(); });

    const rt = BazaarSync.startRealtime({
        action: "profit_hunter",
        enableSse: true,
        onData: function (res) {
            sectors = res?.sectors || [];
            const cats = {};
            sectors.forEach(function (s) { cats[s.category || "Sectoral"] = (cats[s.category || "Sectoral"] || 0) + 1; });
            let html = '<button type="button" class="bs-select-item' + (categoryFilter === "all" ? " selected" : "") + '" data-value="all">All Categories</button>';
            Object.keys(cats).sort().forEach(function (c) {
                html += '<button type="button" class="bs-select-item' + (categoryFilter === c ? " selected" : "") + '" data-value="' + BazaarSync.esc(c) + '">' + BazaarSync.esc(c) + " (" + cats[c] + ")</button>";
            });
            $("#ph-cat-menu").html(html);
            render();
        },
    });
    $("#ph-refresh-btn").on("click", function () { rt.refreshNow(); });
});
</script>
