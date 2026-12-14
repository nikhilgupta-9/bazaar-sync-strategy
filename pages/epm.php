<?php
$defaultSym = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($_GET['symbol'] ?? 'NIFTY')) ?: 'NIFTY');
?>
<div class="bs-page-head">
    <div>
        <h1 class="bs-title">
            Expected Move (EPM)
            <span class="bs-badge badge-up mono" id="epm-spot-badge">Spot —</span>
        </h1>
        <p class="bs-subtitle mono" style="font-size:11px;">
            EPM = (Delta × ΔS) + (0.5 × Gamma × ΔS²) − (|Theta| × days_elapsed) + (Vega × ΔIV_expected)
        </p>
    </div>
    <button type="button" id="epm-refresh-btn" class="bs-btn">Refresh</button>
</div>

<div class="bs-card bs-toolbar">
    <div class="bs-group">
        <div class="bs-tabs" id="epm-symbol-tabs">
            <?php foreach (['NIFTY', 'BANKNIFTY', 'FINNIFTY', 'MIDCPNIFTY', 'SENSEX'] as $idxSym): ?>
                <button type="button" class="bs-tab <?= $defaultSym === $idxSym ? 'active' : '' ?>" data-symbol="<?= $idxSym ?>"><?= $idxSym ?></button>
            <?php endforeach; ?>
        </div>

        <div class="bs-select-wrap" id="epm-more-wrap" data-value="">
            <button type="button" class="bs-select-trigger">
                <span class="bs-select-label">More F&amp;O…</span> <span>▾</span>
            </button>
            <div class="bs-select-menu" id="epm-more-menu"></div>
        </div>
    </div>

    <div class="bs-group">
        <div class="bs-select-wrap" id="epm-expiry-wrap" data-value="">
            <button type="button" class="bs-select-trigger">
                <span class="bs-select-label">Expiry</span> <span>▾</span>
            </button>
            <div class="bs-select-menu" id="epm-expiry-menu"></div>
        </div>

        <div class="bs-select-wrap" id="epm-strike-wrap" data-value="">
            <button type="button" class="bs-select-trigger">
                <span class="bs-select-label">ATM Strike</span> <span>▾</span>
            </button>
            <div class="bs-select-menu" id="epm-strike-menu"></div>
        </div>

        <div class="bs-tabs" id="epm-right-tabs">
            <button type="button" class="bs-tab active" data-right="CE">CE</button>
            <button type="button" class="bs-tab" data-right="PE">PE</button>
        </div>
    </div>
</div>

<!-- Contract Greek EPM Summary KPIs -->
<div class="bs-kpis">
    <div class="bs-kpi"><div class="bs-kpi-label">Option LTP</div><div class="bs-kpi-val mono" id="epm-kpi-ltp">—</div></div>
    <div class="bs-kpi"><div class="bs-kpi-label">Expected Move (±EPM)</div><div class="bs-kpi-val mono up" id="epm-kpi-move">—</div></div>
    <div class="bs-kpi"><div class="bs-kpi-label">Upper / Lower Band</div><div class="bs-kpi-val mono" id="epm-kpi-band">—</div></div>
    <div class="bs-kpi"><div class="bs-kpi-label">IV / Delta / Theta</div><div class="bs-kpi-val mono" style="font-size:14px;" id="epm-kpi-greeks">—</div></div>
</div>

<!-- Interactive SVG Expected Move Band Chart -->
<div class="bs-card" style="padding:12px 14px;margin-bottom:12px;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
        <strong id="epm-chart-title" style="font-size:13px;">Option Premium &amp; Expected Move Band</strong>
        <span class="subtle mono" style="font-size:11px;" id="epm-chart-meta">Loading 5m candles…</span>
    </div>
    <div id="epm-chart-box" style="width:100%;height:230px;overflow:hidden;"></div>
</div>

<!-- EPM Strike Matrix -->
<div class="bs-card bs-desktop-only">
    <div class="bs-table-wrap">
        <table class="bs-table">
            <thead>
                <tr>
                    <th class="num">Strike</th>
                    <th class="num">LTP</th>
                    <th class="num">IV %</th>
                    <th class="num">Delta</th>
                    <th class="num">Gamma</th>
                    <th class="num">Theta</th>
                    <th class="num">Vega</th>
                    <th class="num">EPM ± Move</th>
                    <th class="num">Target Range</th>
                </tr>
            </thead>
            <tbody id="epm-table-body">
                <tr><td colspan="9" class="muted" style="text-align:center;padding:28px;">Loading option EPM chain…</td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="bs-mobile-list" id="epm-mobile-list"></div>

<script>
$(function () {
    let symbol = <?= json_encode($defaultSym) ?>;
    let expiry = "";
    let selectedStrike = null;
    let selectedRight = "CE";
    let epmData = null;
    let lastSeriesKey = "";
    let lastSeriesAt = 0;
    let seriesXhr = null;

    function computeGreekEpc(contract, spot, atmIv) {
        if (!contract) return { epc: 0, upper: 0, lower: 0 };
        const ltp = Number(contract.ltp) || 0;
        const iv = (Number(contract.iv) || Number(atmIv) || 14) / 100;
        const dte = Math.max(0.25, Number(epmData?.remainingTime?.daysToExpiry) || 2);
        const deltaS = spot * iv * Math.sqrt(dte / 365);
        const delta = Number(contract.delta) || 0;
        const gamma = Number(contract.gamma) || 0;
        const theta = Math.abs(Number(contract.theta) || 0);
        const vega = Number(contract.vega) || 0;
        const signedS = selectedRight === "CE" ? deltaS : -deltaS;
        const daysElapsed = 1;
        const deltaIvExpected = 0;
        const raw = Math.abs((delta * signedS) + (0.5 * gamma * deltaS * deltaS) - (theta * daysElapsed) + (vega * deltaIvExpected));
        const fallbackEpm = Number(contract.epm?.calibratedEpm) || (ltp * iv * Math.sqrt(dte / 365));
        const epc = Math.max(0, Number.isFinite(raw) && raw > 0 ? raw : fallbackEpm);
        return { epc: epc, upper: ltp + epc, lower: Math.max(0.05, ltp - epc) };
    }

    function renderSvgChart(seriesRes, bandInfo) {
        const candles = seriesRes?.selectedContract?.candles || seriesRes?.candles || [];
        const $box = $("#epm-chart-box");
        const w = Math.max(300, $box.width() || 720);
        const h = 230;
        if (!candles.length) {
            $box.html('<div class="muted" style="text-align:center;padding-top:95px;">No intraday option candles available for this strike yet.</div>');
            return;
        }
        const slice = candles.slice(-90);
        const vals = [];
        slice.forEach(function (c) {
            vals.push(Number(c.close));
            if (Number.isFinite(Number(c.upperBand))) vals.push(Number(c.upperBand));
            if (Number.isFinite(Number(c.lowerBand))) vals.push(Number(c.lowerBand));
        });
        vals.push(bandInfo.upper, bandInfo.lower);
        const minV = Math.max(0, Math.min.apply(null, vals) * 0.96);
        const maxV = Math.max.apply(null, vals) * 1.04;
        const span = Math.max(1, maxV - minV);
        const padL = 56, padR = 16, padT = 16, padB = 26;
        const plotW = Math.max(120, w - padL - padR);
        const plotH = h - padT - padB;
        const xFor = function (i) { return padL + (i / Math.max(1, slice.length - 1)) * plotW; };
        const yFor = function (v) { return padT + (1 - (v - minV) / span) * plotH; };

        let closePts = [], upPts = [], lowPts = [];
        slice.forEach(function (c, i) {
            const x = xFor(i).toFixed(1);
            closePts.push(x + "," + yFor(Number(c.close)).toFixed(1));
            const ub = Number.isFinite(Number(c.upperBand)) ? Number(c.upperBand) : bandInfo.upper;
            const lb = Number.isFinite(Number(c.lowerBand)) ? Number(c.lowerBand) : bandInfo.lower;
            upPts.push(x + "," + yFor(ub).toFixed(1));
            lowPts.push(x + "," + yFor(lb).toFixed(1));
        });

        const areaPts = upPts.concat(lowPts.slice().reverse()).join(" ");
        const firstLbl = slice[0]?.label || "";
        const midLbl = slice[Math.floor(slice.length / 2)]?.label || "";
        const lastLbl = slice[slice.length - 1]?.label || "";
        const yMid = (padT + plotH / 2).toFixed(1);

        const svg = '<svg viewBox="0 0 ' + w + " " + h + '" width="100%" height="' + h + '">' +
            '<line x1="' + padL + '" y1="' + padT + '" x2="' + (w - padR) + '" y2="' + padT + '" stroke="rgba(148,163,184,0.12)" />' +
            '<line x1="' + padL + '" y1="' + yMid + '" x2="' + (w - padR) + '" y2="' + yMid + '" stroke="rgba(148,163,184,0.12)" />' +
            '<line x1="' + padL + '" y1="' + (h - padB) + '" x2="' + (w - padR) + '" y2="' + (h - padB) + '" stroke="rgba(148,163,184,0.18)" />' +
            '<polygon points="' + areaPts + '" fill="rgba(16,185,129,0.11)" />' +
            '<polyline fill="none" stroke="#10b981" stroke-dasharray="4 3" stroke-width="1.5" points="' + upPts.join(" ") + '" />' +
            '<polyline fill="none" stroke="#f43f5e" stroke-dasharray="4 3" stroke-width="1.5" points="' + lowPts.join(" ") + '" />' +
            '<polyline fill="none" stroke="#3b82f6" stroke-width="2.2" points="' + closePts.join(" ") + '" />' +
            '<text x="4" y="' + (yFor(bandInfo.upper) + 4).toFixed(1) + '" fill="#10b981" font-size="10" font-family="monospace">↑' + BazaarSync.fmtPrice(bandInfo.upper) + "</text>" +
            '<text x="4" y="' + (yFor(bandInfo.lower) + 4).toFixed(1) + '" fill="#f43f5e" font-size="10" font-family="monospace">↓' + BazaarSync.fmtPrice(bandInfo.lower) + "</text>" +
            '<text x="' + padL + '" y="' + (h - 6) + '" fill="#94a3b8" font-size="10" font-family="monospace">' + BazaarSync.esc(firstLbl) + "</text>" +
            '<text x="' + (padL + plotW / 2 - 28).toFixed(0) + '" y="' + (h - 6) + '" fill="#94a3b8" font-size="10" font-family="monospace">' + BazaarSync.esc(midLbl) + "</text>" +
            '<text x="' + (w - padR - 72) + '" y="' + (h - 6) + '" fill="#94a3b8" font-size="10" font-family="monospace">' + BazaarSync.esc(lastLbl) + "</text>" +
            "</svg>";
        $box.html(svg);
    }

    function render() {
        if (!epmData) return;
        const spot = Number(epmData.spotPrice) || 0;
        $("#epm-spot-badge").text(symbol + " Spot ₹" + BazaarSync.fmtPrice(spot));

        const strikes = epmData.strikes || [];
        if (selectedStrike == null || !strikes.some((s) => s.strike === selectedStrike)) {
            selectedStrike = epmData.atmStrike || strikes[0]?.strike || null;
        }

        // Populate expiry menu
        const exps = epmData.expiries || (epmData.expiry ? [epmData.expiry] : []);
        const curExp = expiry || epmData.expiry || exps[0] || "";
        expiry = curExp;
        let expHtml = "";
        exps.forEach(function (ex) {
            expHtml += '<button type="button" class="bs-select-item' + (ex === curExp ? " selected" : "") + '" data-value="' + BazaarSync.esc(ex) + '">' + BazaarSync.esc(ex) + "</button>";
        });
        $("#epm-expiry-menu").html(expHtml);
        if (curExp) $("#epm-expiry-wrap .bs-select-label").text(curExp);

        // Populate strike menu
        let stHtml = "";
        strikes.forEach(function (r) {
            const lbl = r.strike + (r.isAtm ? " (ATM)" : "");
            stHtml += '<button type="button" class="bs-select-item' + (r.strike === selectedStrike ? " selected" : "") + '" data-value="' + r.strike + '">' + lbl + "</button>";
        });
        $("#epm-strike-menu").html(stHtml);
        if (selectedStrike != null) $("#epm-strike-wrap .bs-select-label").text(selectedStrike + (selectedStrike === epmData.atmStrike ? " (ATM)" : ""));

        const activeRow = strikes.find((r) => r.strike === selectedStrike) || strikes[0];
        const contract = activeRow ? activeRow[selectedRight.toLowerCase()] : null;
        const band = computeGreekEpc(contract, spot, epmData.atmIv);

        $("#epm-kpi-ltp").text(contract ? "₹" + BazaarSync.fmtPrice(contract.ltp) : "—");
        $("#epm-kpi-move").text(contract ? "±₹" + BazaarSync.fmtPrice(band.epc) : "—");
        $("#epm-kpi-band").html(contract ? '<span class="down">₹' + BazaarSync.fmtPrice(band.lower) + '</span> → <span class="up">₹' + BazaarSync.fmtPrice(band.upper) + "</span>" : "—");
        $("#epm-kpi-greeks").text(contract ? ("IV " + Number(contract.iv || 0).toFixed(1) + "% · Δ " + Number(contract.delta || 0).toFixed(2) + " · Θ " + Number(contract.theta || 0).toFixed(1)) : "—");
        $("#epm-chart-title").text(symbol + " " + (selectedStrike || "") + " " + selectedRight + " · Expected Move Band");

        // Load series for SVG band chart (deduplicated per selection + 15s cooldown)
        if (selectedStrike != null) {
            const sKey = [symbol, curExp, selectedStrike, selectedRight].join("|");
            const nowMs = Date.now();
            if (sKey !== lastSeriesKey || (nowMs - lastSeriesAt) > 15000) {
                lastSeriesKey = sKey;
                lastSeriesAt = nowMs;
                if (seriesXhr && seriesXhr.readyState !== 4) {
                    try { seriesXhr.abort(); } catch (_) {}
                }
                seriesXhr = BazaarSync.fetchApi(
                    "epm_series",
                    { symbol: symbol, strike: selectedStrike, right: selectedRight, expiry: curExp },
                    function (sRes) {
                        const list = sRes?.selectedContract?.candles || sRes?.candles || [];
                        $("#epm-chart-meta").text(list.length + " × 5m candles");
                        renderSvgChart(sRes, band);
                    },
                    function (errMsg) {
                        if (errMsg && errMsg.indexOf("abort") === -1) {
                            $("#epm-chart-meta").text("Chart feed unavailable");
                        }
                    }
                );
            }
        }

        let tHtml = "", mHtml = "";
        strikes.forEach(function (r) {
            const c = r[selectedRight.toLowerCase()];
            if (!c) return;
            const b = computeGreekEpc(c, spot, epmData.atmIv);
            const hl = r.isAtm ? ' style="background:var(--up-bg);font-weight:700;"' : "";
            tHtml += "<tr" + hl + ">" +
                '<td class="num"><strong>' + r.strike + (r.isAtm ? ' <span class="bs-badge badge-up">ATM</span>' : "") + "</strong></td>" +
                '<td class="num">₹' + BazaarSync.fmtPrice(c.ltp) + "</td>" +
                '<td class="num">' + Number(c.iv || 0).toFixed(1) + "%</td>" +
                '<td class="num">' + Number(c.delta || 0).toFixed(3) + "</td>" +
                '<td class="num">' + Number(c.gamma || 0).toFixed(5) + "</td>" +
                '<td class="num down">' + Number(c.theta || 0).toFixed(2) + "</td>" +
                '<td class="num">' + Number(c.vega || 0).toFixed(2) + "</td>" +
                '<td class="num up"><strong>±₹' + BazaarSync.fmtPrice(b.epc) + "</strong></td>" +
                '<td class="num">₹' + BazaarSync.fmtPrice(b.lower) + " – ₹" + BazaarSync.fmtPrice(b.upper) + "</td>" +
                "</tr>";

            mHtml += '<div class="bs-mobile-card">' +
                '<div style="display:flex;justify-content:space-between;align-items:center;">' +
                "<strong>" + r.strike + " " + selectedRight + (r.isAtm ? ' <span class="bs-badge badge-up">ATM</span>' : "") + "</strong>" +
                '<span class="mono">LTP <strong>₹' + BazaarSync.fmtPrice(c.ltp) + "</strong></span></div>" +
                '<div style="display:flex;justify-content:space-between;font-size:11px;" class="mono">' +
                '<span class="up">EPM ±₹' + BazaarSync.fmtPrice(b.epc) + "</span>" +
                '<span class="muted">Band ₹' + BazaarSync.fmtPrice(b.lower) + "–" + BazaarSync.fmtPrice(b.upper) + "</span></div>" +
                "</div>";
        });
        $("#epm-table-body").html(tHtml);
        $("#epm-mobile-list").html(mHtml);
    }

    // Load More F&O symbols list cleanly
    BazaarSync.fetchApi("symbols", {}, function (res) {
        const stocks = res?.stocks || [];
        let html = "";
        stocks.forEach(function (sym) {
            html += '<button type="button" class="bs-select-item" data-value="' + BazaarSync.esc(sym) + '">' + BazaarSync.esc(sym) + "</button>";
        });
        $("#epm-more-menu").html(html);
    });

    const rt = BazaarSync.startRealtime({
        action: "epm",
        enableSse: true,
        getParams: function () { return { symbol: symbol, expiry: expiry }; },
        onData: function (res) {
            epmData = res;
            render();
        },
        onError: function (msg) {
            $("#epm-table-body").html('<tr><td colspan="9" class="down" style="text-align:center;padding:24px;">' + BazaarSync.esc(msg) + "</td></tr>");
        },
    });

    $("#epm-symbol-tabs .bs-tab").on("click", function () {
        $("#epm-symbol-tabs .bs-tab").removeClass("active");
        $(this).addClass("active");
        symbol = $(this).data("symbol");
        expiry = "";
        selectedStrike = null;
        $("#epm-more-wrap .bs-select-label").text("More F&O…");
        rt.refreshNow();
    });

    $("#epm-more-wrap").on("bs:change", function (_e, val) {
        symbol = val;
        expiry = "";
        selectedStrike = null;
        $("#epm-symbol-tabs .bs-tab").removeClass("active");
        rt.refreshNow();
    });

    $("#epm-expiry-wrap").on("bs:change", function (_e, val) { expiry = val; selectedStrike = null; rt.refreshNow(); });
    $("#epm-strike-wrap").on("bs:change", function (_e, val) { selectedStrike = Number(val); render(); });
    $("#epm-right-tabs .bs-tab").on("click", function () { $("#epm-right-tabs .bs-tab").removeClass("active"); $(this).addClass("active"); selectedRight = $(this).data("right"); render(); });
    $("#epm-refresh-btn").on("click", function () { rt.refreshNow(); });
});
</script>
