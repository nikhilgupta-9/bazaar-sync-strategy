<div class="bs-page-head">
    <div>
        <h1 class="bs-title">
            Candlestick Scanner
            <span class="bs-badge badge-muted mono" id="cs-scanned-badge">500 Stocks</span>
        </h1>
        <p class="bs-subtitle">
            Top 12 popular candlestick patterns scanned across Nifty 500 · Click any pattern card to view matching stocks
        </p>
    </div>
    <button type="button" id="cs-refresh-btn" class="bs-btn">Refresh</button>
</div>

<!-- 12 Popular Candlestick Pattern Cards -->
<div class="bs-pattern-grid" id="cs-pattern-cards"></div>

<div class="bs-card bs-toolbar">
    <div class="bs-group">
        <div class="bs-tabs" id="cs-bias-tabs">
            <button type="button" class="bs-tab active" data-bias="all">All Bias</button>
            <button type="button" class="bs-tab" data-bias="bullish">Bullish</button>
            <button type="button" class="bs-tab" data-bias="bearish">Bearish</button>
            <button type="button" class="bs-tab" data-bias="neutral">Neutral</button>
        </div>
    </div>
    <div class="bs-group">
        <input type="text" id="cs-search" class="bs-input" placeholder="Search stock or sector…" />
        <span id="cs-filter-meta" class="subtle mono" style="font-size:11px;"></span>
        <button type="button" id="cs-clear-pattern" class="bs-btn bs-btn-xs" style="display:none;">Show All Patterns</button>
    </div>
</div>

<div class="bs-card bs-desktop-only">
    <div class="bs-table-wrap">
        <table class="bs-table">
            <thead>
                <tr>
                    <th>Stock</th>
                    <th class="num">LTP</th>
                    <th class="num">% Chg</th>
                    <th>Pattern</th>
                    <th>Bias</th>
                    <th class="num">Body %</th>
                    <th class="num">Date</th>
                    <th class="num">AI Chart</th>
                </tr>
            </thead>
            <tbody id="cs-table-body">
                <tr><td colspan="8" class="muted" style="text-align:center;padding:30px;">Scanning 500 stocks…</td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="bs-mobile-list" id="cs-mobile-list"></div>

<script>
$(function () {
    const CORE_PATTERNS = [
        { key: "doji", label: "Doji", bias: "neutral" },
        { key: "bullish_engulfing", label: "Bullish Engulfing", bias: "bullish" },
        { key: "bearish_engulfing", label: "Bearish Engulfing", bias: "bearish" },
        { key: "hammer", label: "Hammer", bias: "bullish" },
        { key: "shooting_star", label: "Shooting Star", bias: "bearish" },
        { key: "morning_star", label: "Morning Star", bias: "bullish" },
        { key: "evening_star", label: "Evening Star", bias: "bearish" },
        { key: "dragonfly_doji", label: "Dragonfly Doji", bias: "bullish" },
        { key: "gravestone_doji", label: "Gravestone Doji", bias: "bearish" },
        { key: "inverted_hammer", label: "Inverted Hammer", bias: "bullish" },
        { key: "bullish_marubozu", label: "Bullish Marubozu", bias: "bullish" },
        { key: "bearish_marubozu", label: "Bearish Marubozu", bias: "bearish" },
    ];

    let allResults = [];
    let patternCounts = {};
    let selectedPattern = "all";
    let biasFilter = "all";
    let query = "";

    function renderPatternCards() {
        let html = "";
        CORE_PATTERNS.forEach(function (p) {
            const cnt = patternCounts[p.key] || 0;
            const active = selectedPattern === p.key ? " active" : "";
            const badgeCls = p.bias === "bullish" ? "badge-up" : p.bias === "bearish" ? "badge-down" : "badge-muted";
            html += '<button type="button" class="bs-pattern-card' + active + '" data-pattern="' + p.key + '">' +
                '<div style="display:flex;justify-content:space-between;align-items:center;gap:6px;">' +
                '<span class="bs-badge ' + badgeCls + '" style="text-transform:uppercase;font-size:10px;">' + p.bias + "</span>" +
                '<span class="mono" style="font-weight:800;font-size:14px;">' + cnt + "</span></div>" +
                '<div style="margin-top:6px;font-weight:700;font-size:13px;">' + BazaarSync.esc(p.label) + "</div>" +
                "</button>";
        });
        $("#cs-pattern-cards").html(html);
        $("#cs-clear-pattern").toggle(selectedPattern !== "all");
    }

    function getPatternIds(r) {
        const out = [];
        if (r.pattern) out.push(String(r.pattern));
        if (Array.isArray(r.patterns)) {
            r.patterns.forEach(function (p) {
                if (typeof p === "string") out.push(p);
                else if (p && p.id) out.push(String(p.id));
            });
        }
        return out;
    }

    function renderRows() {
        const q = query.trim().toLowerCase();
        const filtered = allResults.filter(function (r) {
            const ids = getPatternIds(r);
            if (!ids.length) return false;
            if (selectedPattern !== "all") {
                if (ids.indexOf(selectedPattern) === -1) return false;
            }
            if (biasFilter !== "all" && r.bias !== biasFilter) return false;
            if (q && r.symbol.toLowerCase().indexOf(q) === -1 && String(r.sector || "").toLowerCase().indexOf(q) === -1) return false;
            return true;
        });

        $("#cs-filter-meta").text("Showing " + Math.min(filtered.length, 180) + " of " + filtered.length + " matches");

        if (!filtered.length) {
            $("#cs-table-body").html('<tr><td colspan="8" class="muted" style="text-align:center;padding:28px;">No matching candlestick formations found.</td></tr>');
            $("#cs-mobile-list").html('<div class="bs-card muted" style="padding:24px;text-align:center;">No matching patterns.</div>');
            return;
        }

        let tHtml = "", mHtml = "";
        filtered.slice(0, 180).forEach(function (r) {
            const p = Number(r.pChange) || 0;
            const bCls = r.bias === "bullish" ? "badge-up" : r.bias === "bearish" ? "badge-down" : "badge-muted";
            const chartHref = BazaarSync.aiChartUrl(r.symbol);

            tHtml += "<tr>" +
                '<td><div style="display:flex;align-items:center;gap:8px;">' + BazaarSync.logoHtml(r.symbol) +
                '<div><strong>' + BazaarSync.esc(r.symbol) + '</strong><div class="subtle" style="font-size:11px;">' + BazaarSync.esc(r.sector || r.name || "") + "</div></div></div></td>" +
                '<td class="num"><strong>₹' + BazaarSync.fmtPrice(r.price) + "</strong></td>" +
                '<td class="num ' + (p >= 0 ? "up" : "down") + '"><strong>' + BazaarSync.fmtPct(p) + "</strong></td>" +
                '<td><strong>' + BazaarSync.esc(r.patternLabel || r.pattern) + "</strong></td>" +
                '<td><span class="bs-badge ' + bCls + '" style="text-transform:capitalize;">' + BazaarSync.esc(r.bias || "neutral") + "</span></td>" +
                '<td class="num">' + (r.bodyPct != null ? Number(r.bodyPct).toFixed(1) + "%" : "—") + "</td>" +
                '<td class="num muted">' + BazaarSync.esc(r.tradeDate || "") + "</td>" +
                '<td class="num"><a href="' + chartHref + '" target="_blank" rel="noopener" class="bs-btn bs-btn-xs bs-btn-primary">AI Chart ↗</a></td>' +
                "</tr>";

            mHtml += '<div class="bs-mobile-card">' +
                '<div style="display:flex;justify-content:space-between;align-items:center;">' +
                '<div style="display:flex;align-items:center;gap:8px;">' + BazaarSync.logoHtml(r.symbol) +
                '<div><strong>' + BazaarSync.esc(r.symbol) + '</strong><div class="subtle" style="font-size:11px;">' + BazaarSync.esc(r.patternLabel || r.pattern) + "</div></div></div>" +
                '<div class="mono" style="text-align:right;"><strong>₹' + BazaarSync.fmtPrice(r.price) + '</strong><div class="' + (p >= 0 ? "up" : "down") + '" style="font-size:11px;font-weight:700;">' + BazaarSync.fmtPct(p) + "</div></div></div>" +
                '<div style="display:flex;justify-content:space-between;align-items:center;">' +
                '<span class="bs-badge ' + bCls + '" style="text-transform:capitalize;">' + BazaarSync.esc(r.bias || "neutral") + " · Body " + (r.bodyPct != null ? Number(r.bodyPct).toFixed(0) + "%" : "—") + "</span>" +
                '<a href="' + chartHref + '" target="_blank" rel="noopener" class="bs-btn bs-btn-xs bs-btn-primary">AI Chart ↗</a></div>' +
                "</div>";
        });
        $("#cs-table-body").html(tHtml);
        $("#cs-mobile-list").html(mHtml);
    }

    $(document).on("click", ".bs-pattern-card", function () {
        const pat = $(this).data("pattern");
        selectedPattern = selectedPattern === pat ? "all" : pat;
        if (selectedPattern !== "all") {
            biasFilter = "all";
            $("#cs-bias-tabs .bs-tab").removeClass("active").filter('[data-bias="all"]').addClass("active");
        }
        renderPatternCards();
        renderRows();
    });

    $("#cs-clear-pattern").on("click", function () {
        selectedPattern = "all";
        renderPatternCards();
        renderRows();
    });

    $("#cs-bias-tabs .bs-tab").on("click", function () {
        $("#cs-bias-tabs .bs-tab").removeClass("active");
        $(this).addClass("active");
        biasFilter = $(this).data("bias");
        renderRows();
    });

    $("#cs-search").on("input", function () {
        query = $(this).val();
        renderRows();
    });

    const rt = BazaarSync.startRealtime({
        action: "candle_scanner",
        enableSse: true,
        onData: function (res) {
            allResults = res?.results || [];
            patternCounts = res?.patternCounts || {};
            const totalScanned = res?.summary?.totalScanned || allResults.length;
            $("#cs-scanned-badge").text(totalScanned + " Stocks · " + allResults.length + " Signals");
            renderPatternCards();
            renderRows();
        },
    });
    $("#cs-refresh-btn").on("click", function () { rt.refreshNow(); });
});
</script>
