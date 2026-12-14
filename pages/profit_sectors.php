<div class="bs-page-head">
    <div>
        <h1 class="bs-title">
            Profit Sectors Performance
            <span class="bs-badge badge-muted mono" id="ps-mode-badge">Live</span>
        </h1>
        <p class="bs-subtitle">
            25 NSE Sectoral &amp; Thematic Indices · Click any sector to inspect stocks in right-side drawer
        </p>
    </div>
    <div class="bs-group">
        <div class="bs-tabs" id="ps-feed-tabs">
            <button type="button" class="bs-tab active" data-feed="live">Live</button>
            <button type="button" class="bs-tab" data-feed="historical">Historical</button>
        </div>
        <button type="button" id="ps-refresh-btn" class="bs-btn">Refresh</button>
    </div>
</div>

<div class="bs-card bs-toolbar" id="ps-hist-bar" style="display:none;">
    <div class="bs-group">
        <span class="muted" style="font-size:12px;font-weight:700;">Session Date:</span>
        <input type="date" id="ps-date-input" class="bs-input mono" />
        <div class="bs-select-wrap" id="ps-session-wrap" data-value="">
            <button type="button" class="bs-select-trigger">
                <span class="bs-select-label">Sessions…</span> <span>▾</span>
            </button>
            <div class="bs-select-menu" id="ps-session-menu"></div>
        </div>
        <button type="button" id="ps-show-hist-btn" class="bs-btn bs-btn-primary">Show Data</button>
    </div>
</div>

<div class="bs-card bs-toolbar">
    <div class="bs-group">
        <div class="bs-tabs" id="ps-tf-tabs">
            <button type="button" class="bs-tab active" data-tf="1D">1D</button>
            <button type="button" class="bs-tab" data-tf="1W">1W</button>
            <button type="button" class="bs-tab" data-tf="1M">1M</button>
            <button type="button" class="bs-tab" data-tf="3M">3M</button>
            <button type="button" class="bs-tab" data-tf="6M">6M</button>
            <button type="button" class="bs-tab" data-tf="1Y">1Y</button>
        </div>
    </div>
    <div class="bs-group">
        <input type="text" id="ps-search" class="bs-input" placeholder="Search sector…" />
    </div>
</div>

<div class="bs-kpis" id="ps-kpis">
    <div class="bs-kpi"><div class="bs-kpi-label">Sectors</div><div class="bs-kpi-val mono" id="ps-kpi-total">—</div></div>
    <div class="bs-kpi"><div class="bs-kpi-label">Gainers / Losers</div><div class="bs-kpi-val mono" id="ps-kpi-breadth">—</div></div>
    <div class="bs-kpi"><div class="bs-kpi-label">Top Gainer</div><div class="bs-kpi-val mono up" id="ps-kpi-top">—</div></div>
    <div class="bs-kpi"><div class="bs-kpi-label">Weakest</div><div class="bs-kpi-val mono down" id="ps-kpi-low">—</div></div>
</div>

<div class="bs-card bs-desktop-only">
    <div class="bs-table-wrap">
        <table class="bs-table">
            <thead>
                <tr>
                    <th data-sort="label">Sector</th>
                    <th class="num" data-sort="price">Index LTP</th>
                    <th class="num" data-sort="activeReturn">Active %</th>
                    <th class="num">1D %</th>
                    <th class="num">1W %</th>
                    <th class="num">1M %</th>
                    <th class="num">3M %</th>
                    <th class="num">1Y %</th>
                    <th class="num">Action</th>
                </tr>
            </thead>
            <tbody id="ps-table-body">
                <tr><td colspan="9" class="muted" style="text-align:center;padding:30px;">Loading 25 sectors…</td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="bs-mobile-list" id="ps-mobile-list"></div>

<!-- Right Side Constituent Stocks Drawer -->
<div class="bs-drawer-backdrop" id="ps-drawer">
    <div class="bs-drawer">
        <div class="bs-drawer-head">
            <div>
                <h2 style="margin:0;font-size:16px;font-weight:800;" id="ps-drawer-title">Sector Stocks</h2>
                <div class="subtle" style="font-size:11px;" id="ps-drawer-sub">Live constituents</div>
            </div>
            <div class="bs-group">
                <a href="#" target="_blank" rel="noopener" id="ps-drawer-chart" class="bs-btn bs-btn-primary bs-btn-xs">AI Chart ↗</a>
                <button type="button" id="ps-drawer-close" class="bs-btn bs-btn-xs">Close</button>
            </div>
        </div>
        <div style="padding:10px 16px;border-bottom:1px solid var(--border-line);display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
            <div class="bs-tabs" id="ps-drawer-sort">
                <button type="button" class="bs-tab active" data-sort="pChange">% Chg</button>
                <button type="button" class="bs-tab" data-sort="price">LTP</button>
                <button type="button" class="bs-tab" data-sort="symbol">Name</button>
            </div>
            <button type="button" id="ps-drawer-dir" class="bs-btn bs-btn-xs">Descending ↓</button>
        </div>
        <div class="bs-drawer-body" id="ps-drawer-body"></div>
    </div>
</div>

<script>
$(function () {
    let sectors = [];
    let timeframe = "1D";
    let feedMode = "live";
    let selectedDate = "";
    let availableDates = [];
    let query = "";
    let sortKey = "activeReturn";
    let sortDir = "desc";

    let drawerStocks = [];
    let drawerSort = "pChange";
    let drawerDir = "desc";

    function retVal(sec, tf) {
        if (sec.returns && sec.returns[tf] != null) return Number(sec.returns[tf]) || 0;
        return Number(sec.pChange) || 0;
    }

    function render() {
        const q = query.trim().toLowerCase();
        const list = sectors.filter(function (s) {
            return !q || String(s.label || "").toLowerCase().indexOf(q) !== -1 || String(s.category || "").toLowerCase().indexOf(q) !== -1;
        });

        list.sort(function (a, b) {
            if (sortKey === "label") return sortDir === "asc" ? a.label.localeCompare(b.label) : b.label.localeCompare(a.label);
            const va = sortKey === "activeReturn" ? retVal(a, timeframe) : (Number(a[sortKey]) || 0);
            const vb = sortKey === "activeReturn" ? retVal(b, timeframe) : (Number(b[sortKey]) || 0);
            return sortDir === "asc" ? va - vb : vb - va;
        });

        let gainers = 0, losers = 0;
        const ranked = [...sectors].sort((a, b) => retVal(b, timeframe) - retVal(a, timeframe));
        sectors.forEach(function (s) {
            const v = retVal(s, timeframe);
            if (v >= 0) gainers++; else losers++;
        });
        $("#ps-kpi-total").text(sectors.length);
        $("#ps-kpi-breadth").html('<span class="up">' + gainers + '</span> / <span class="down">' + losers + '</span>');
        if (ranked[0]) $("#ps-kpi-top").text(ranked[0].short + " " + BazaarSync.fmtPct(retVal(ranked[0], timeframe)));
        if (ranked[ranked.length - 1]) $("#ps-kpi-low").text(ranked[ranked.length - 1].short + " " + BazaarSync.fmtPct(retVal(ranked[ranked.length - 1], timeframe)));

        if (!list.length) {
            $("#ps-table-body").html('<tr><td colspan="9" class="muted" style="text-align:center;padding:24px;">No sectors found.</td></tr>');
            $("#ps-mobile-list").html("");
            return;
        }

        let tHtml = "", mHtml = "";
        list.forEach(function (s) {
            const act = retVal(s, timeframe);
            const fmtCell = function (tf) {
                const v = retVal(s, tf);
                return '<span class="' + (v >= 0 ? "up" : "down") + '">' + BazaarSync.fmtPct(v) + "</span>";
            };
            const chartUrl = BazaarSync.aiChartUrl(s.key);

            tHtml += '<tr class="ps-row" data-key="' + BazaarSync.esc(s.key) + '" data-label="' + BazaarSync.esc(s.label) + '" style="cursor:pointer;">' +
                '<td><strong>' + BazaarSync.esc(s.label) + '</strong><div class="subtle" style="font-size:11px;">' + BazaarSync.esc(s.category) + "</div></td>" +
                '<td class="num"><strong>' + BazaarSync.fmtPrice(s.price) + "</strong></td>" +
                '<td class="num ' + (act >= 0 ? "up" : "down") + '"><strong>' + BazaarSync.fmtPct(act) + "</strong></td>" +
                '<td class="num">' + fmtCell("1D") + "</td>" +
                '<td class="num">' + fmtCell("1W") + "</td>" +
                '<td class="num">' + fmtCell("1M") + "</td>" +
                '<td class="num">' + fmtCell("3M") + "</td>" +
                '<td class="num">' + fmtCell("1Y") + "</td>" +
                '<td class="num"><button type="button" class="bs-btn bs-btn-xs ps-open-btn" data-key="' + BazaarSync.esc(s.key) + '" data-label="' + BazaarSync.esc(s.label) + '">Stocks</button> ' +
                '<a href="' + chartUrl + '" target="_blank" rel="noopener" class="bs-btn bs-btn-xs bs-btn-primary" onclick="event.stopPropagation()">AI Chart ↗</a></td>' +
                "</tr>";

            mHtml += '<div class="bs-mobile-card ps-open-btn" data-key="' + BazaarSync.esc(s.key) + '" data-label="' + BazaarSync.esc(s.label) + '" style="cursor:pointer;">' +
                '<div style="display:flex;justify-content:space-between;align-items:center;">' +
                '<div><strong>' + BazaarSync.esc(s.label) + '</strong><div class="subtle" style="font-size:11px;">' + BazaarSync.esc(s.category) + "</div></div>" +
                '<div style="text-align:right;" class="mono"><strong>' + BazaarSync.fmtPrice(s.price) + '</strong><div class="' + (act >= 0 ? "up" : "down") + '" style="font-weight:800;font-size:12px;">' + BazaarSync.fmtPct(act) + "</div></div></div>" +
                '<div style="display:flex;justify-content:space-between;font-size:11px;">' +
                '<span class="mono muted">1W: ' + fmtCell("1W") + " · 1M: " + fmtCell("1M") + "</span>" +
                '<a href="' + chartUrl + '" target="_blank" rel="noopener" class="bs-btn bs-btn-xs bs-btn-primary" onclick="event.stopPropagation()">AI Chart ↗</a></div>' +
                "</div>";
        });
        $("#ps-table-body").html(tHtml);
        $("#ps-mobile-list").html(mHtml);
    }

    function renderDrawerStocks() {
        const sorted = [...drawerStocks].sort(function (a, b) {
            if (drawerSort === "symbol") return drawerDir === "asc" ? a.symbol.localeCompare(b.symbol) : b.symbol.localeCompare(a.symbol);
            const va = Number(a[drawerSort]) || 0;
            const vb = Number(b[drawerSort]) || 0;
            return drawerDir === "asc" ? va - vb : vb - va;
        });
        if (!sorted.length) {
            $("#ps-drawer-body").html('<div class="muted" style="text-align:center;padding:30px;">No constituent stocks available.</div>');
            return;
        }
        let html = "";
        sorted.forEach(function (st) {
            const p = Number(st.pChange) || 0;
            html += '<div style="display:flex;align-items:center;justify-content:space-between;padding:9px 0;border-bottom:1px solid var(--border-line);">' +
                '<div style="display:flex;align-items:center;gap:9px;">' + BazaarSync.logoHtml(st.symbol) +
                '<div><strong>' + BazaarSync.esc(st.symbol) + "</strong></div></div>" +
                '<div style="display:flex;align-items:center;gap:10px;">' +
                '<div class="mono" style="text-align:right;"><strong>₹' + BazaarSync.fmtPrice(st.price) + '</strong><div class="' + (p >= 0 ? "up" : "down") + '" style="font-size:11px;font-weight:700;">' + BazaarSync.fmtPct(p) + "</div></div>" +
                '<a href="' + BazaarSync.aiChartUrl(st.symbol) + '" target="_blank" rel="noopener" class="bs-btn bs-btn-xs">AI Chart ↗</a>' +
                "</div></div>";
        });
        $("#ps-drawer-body").html(html);
    }

    function openSectorDrawer(key, label) {
        $("#ps-drawer-title").text(label || key);
        $("#ps-drawer-sub").text(feedMode === "historical" && selectedDate ? "Historical · " + selectedDate : "Live constituent stocks");
        $("#ps-drawer-chart").attr("href", BazaarSync.aiChartUrl(key));
        $("#ps-drawer-body").html('<div class="muted" style="text-align:center;padding:30px;">Loading constituent stocks…</div>');
        $("#ps-drawer").addClass("open");
        BazaarSync.fetchApi("sector_stocks", { sector: key, date: feedMode === "historical" ? selectedDate : "" }, function (res) {
            drawerStocks = res?.stocks || [];
            renderDrawerStocks();
        });
    }

    $(document).on("click", ".ps-row, .ps-open-btn", function () {
        openSectorDrawer($(this).data("key"), $(this).data("label"));
    });

    $("#ps-drawer-close").on("click", function () { $("#ps-drawer").removeClass("open"); });
    $("#ps-drawer").on("click", function (e) { if (e.target === this) $(this).removeClass("open"); });

    $("#ps-drawer-sort .bs-tab").on("click", function () {
        $("#ps-drawer-sort .bs-tab").removeClass("active");
        $(this).addClass("active");
        drawerSort = $(this).data("sort");
        renderDrawerStocks();
    });

    $("#ps-drawer-dir").on("click", function () {
        drawerDir = drawerDir === "desc" ? "asc" : "desc";
        $(this).text(drawerDir === "desc" ? "Descending ↓" : "Ascending ↑");
        renderDrawerStocks();
    });

    const rt = BazaarSync.startRealtime({
        action: "sector_performance",
        enableSse: true,
        getParams: function () {
            return {
                timeframe: timeframe,
                date: feedMode === "historical" ? selectedDate : "",
            };
        },
        onData: function (res) {
            sectors = res?.sectors || [];
            if (Array.isArray(res?.availableDates) && res.availableDates.length) {
                availableDates = res.availableDates;
                if (!$("#ps-date-input").val()) $("#ps-date-input").val(availableDates[0]);
                let menuHtml = "";
                availableDates.slice(0, 45).forEach(function (d) {
                    menuHtml += '<button type="button" class="bs-select-item" data-value="' + BazaarSync.esc(d) + '">' + BazaarSync.esc(d) + "</button>";
                });
                $("#ps-session-menu").html(menuHtml);
            }
            $("#ps-mode-badge").text(feedMode === "historical" && res?.resolvedDate ? "Hist: " + res.resolvedDate : "Live");
            render();
        },
    });

    $("#ps-tf-tabs .bs-tab").on("click", function () {
        $("#ps-tf-tabs .bs-tab").removeClass("active");
        $(this).addClass("active");
        timeframe = $(this).data("tf");
        rt.refreshNow();
    });

    $("#ps-feed-tabs .bs-tab").on("click", function () {
        $("#ps-feed-tabs .bs-tab").removeClass("active");
        $(this).addClass("active");
        feedMode = $(this).data("feed");
        if (feedMode === "historical") {
            $("#ps-hist-bar").show();
            selectedDate = $("#ps-date-input").val() || availableDates[0] || "";
        } else {
            $("#ps-hist-bar").hide();
            selectedDate = "";
        }
        rt.refreshNow();
    });

    $("#ps-session-wrap").on("bs:change", function (_e, val) {
        $("#ps-date-input").val(val);
        selectedDate = val;
        rt.refreshNow();
    });

    $("#ps-show-hist-btn").on("click", function () {
        selectedDate = $("#ps-date-input").val();
        rt.refreshNow();
    });

    $("#ps-search").on("input", function () { query = $(this).val(); render(); });
    $("#ps-refresh-btn").on("click", function () { rt.refreshNow(); });
    $("th[data-sort]").on("click", function () {
        const k = $(this).data("sort");
        if (sortKey === k) sortDir = sortDir === "asc" ? "desc" : "asc";
        else { sortKey = k; sortDir = k === "label" ? "asc" : "desc"; }
        render();
    });
});
</script>
