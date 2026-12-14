<?php
$chartSym = strtoupper(preg_replace('/[^A-Za-z0-9_&-]/', '', (string) ($_GET['symbol'] ?? 'NIFTY')) ?: 'NIFTY');
?>
<script src="https://unpkg.com/lightweight-charts@4.2.0/dist/lightweight-charts.standalone.production.js"></script>

<div class="bs-page-head" style="margin-bottom:8px;">
    <div>
        <h1 class="bs-title">
            AI Chart Pro · <span id="ac-sym-label"><?= htmlspecialchars($chartSym) ?></span>
            <span class="bs-badge badge-up mono" id="ac-ltp-badge">—</span>
        </h1>
    </div>
    <div class="bs-group">
        <span id="ac-save-toast" class="bs-badge badge-up" style="display:none;">Layout Saved</span>
    </div>
</div>

<div class="bs-card" id="ac-chart-card" style="overflow:visible;">
    <!-- Unified StockMojo-Style TradingView Toolbar -->
    <div class="bs-tv-toolbar">
        <div class="bs-group">
            <div class="bs-tabs" id="ac-tf-tabs">
                <?php foreach (['1m', '5m', '15m', '1h', '1D', '1W'] as $tfOpt): ?>
                    <button type="button" class="bs-tab <?= $tfOpt === '15m' ? 'active' : '' ?>" data-tf="<?= $tfOpt ?>"><?= $tfOpt ?></button>
                <?php endforeach; ?>
            </div>

            <!-- Candle Style Switcher -->
            <div class="bs-dropdown-pop" id="ac-style-pop">
                <button type="button" class="bs-btn bs-btn-xs" id="ac-style-btn" title="Candle Style">
                    <span class="mono">||</span> <span id="ac-style-lbl">Candles</span> <span>▾</span>
                </button>
                <div class="bs-dropdown-panel" style="min-width:150px;">
                    <button type="button" class="bs-select-item selected" data-style="candles">Candles</button>
                    <button type="button" class="bs-select-item" data-style="hollow">Hollow Candles</button>
                    <button type="button" class="bs-select-item" data-style="line">Line</button>
                    <button type="button" class="bs-select-item" data-style="area">Area</button>
                </div>
            </div>

            <!-- fx Indicators Dropdown -->
            <div class="bs-dropdown-pop" id="ac-ind-pop">
                <button type="button" class="bs-btn bs-btn-xs" id="ac-ind-btn">
                    <span style="font-style:italic;font-weight:900;color:var(--up);">fx</span> Indicators
                    <span class="bs-badge badge-up mono" id="ac-ind-count">2</span>
                </button>
                <div class="bs-dropdown-panel" style="min-width:225px;">
                    <div class="subtle" style="font-size:10px;font-weight:800;padding:4px 8px;text-transform:uppercase;">AI Indicators</div>
                    <button type="button" class="bs-select-item selected ac-ind-item" data-ind="pdh"><span>AI Prev Day H/L</span><span class="mono">✓</span></button>
                    <button type="button" class="bs-select-item ac-ind-item" data-ind="mtf"><span>AI Week / Month</span><span class="mono"></span></button>
                    <button type="button" class="bs-select-item ac-ind-item" data-ind="ema"><span>AI EMA 20</span><span class="mono"></span></button>
                    <button type="button" class="bs-select-item ac-ind-item" data-ind="fib"><span>AI Auto Fib</span><span class="mono"></span></button>
                    <button type="button" class="bs-select-item selected ac-ind-item" data-ind="smc"><span>AI FVG &amp; Structure</span><span class="mono">✓</span></button>
                </div>
            </div>

            <!-- Order Flow Dropdown -->
            <div class="bs-dropdown-pop" id="ac-of-pop">
                <button type="button" class="bs-btn bs-btn-xs" id="ac-of-btn" style="border-color:rgba(59,130,246,0.4);color:var(--info);">
                    <span>Order flow</span>
                    <span class="bs-badge badge-blue mono" id="ac-of-count">1</span>
                    <span>▾</span>
                </button>
                <div class="bs-dropdown-panel" style="min-width:240px;">
                    <div class="subtle" style="font-size:10px;font-weight:800;padding:4px 8px;text-transform:uppercase;">Order Flow Tools</div>
                    <button type="button" class="bs-select-item selected ac-of-item" data-of="volume"><span>Volume Bars</span><span class="mono">V</span></button>
                    <button type="button" class="bs-select-item ac-of-item" data-of="delta"><span>AI Per-Candle Delta</span><span class="mono">D</span></button>
                    <button type="button" class="bs-select-item ac-of-item" data-of="big"><span>AI Big Trades</span><span class="mono">B</span></button>
                    <button type="button" class="bs-select-item ac-of-item" data-of="footprint"><span>AI Footprint POC</span><span class="mono">F</span></button>
                    <button type="button" class="bs-select-item ac-of-item" data-of="vp"><span>AI Session Profile (VP)</span><span class="mono">S</span></button>
                    <div style="border-top:1px solid var(--border-line);margin:4px 0;"></div>
                    <button type="button" class="bs-select-item" id="ac-hide-candles-btn"><span>Hide Candles</span><span class="mono"></span></button>
                </div>
            </div>
        </div>

        <!-- Center StockMojo Blue Symbol / Option Contract Selector Pill -->
        <button type="button" class="bs-sym-pill" id="ac-open-search">
            <span class="bs-sym-pill-icon">🔍</span>
            <span>
                <span class="bs-sym-pill-main mono" id="ac-pill-label"><?= htmlspecialchars($chartSym) ?></span>
                <span class="bs-sym-pill-sub">CLICK TO CHANGE</span>
            </span>
        </button>

        <!-- Right Controls: Replay, Undo/Redo, Save, Fullscreen, Camera -->
        <div class="bs-group">
            <button type="button" class="bs-btn bs-btn-xs" id="ac-replay-toggle" title="Bar Replay">
                <span>◁◁ Replay</span>
                <span class="bs-badge-new">NEW</span>
            </button>
            <button type="button" class="bs-btn bs-btn-xs" id="ac-undo-btn" title="Zoom Out / Undo View">↶</button>
            <button type="button" class="bs-btn bs-btn-xs" id="ac-redo-btn" title="Fit / Reset View">↷</button>
            <button type="button" class="bs-btn bs-btn-xs" id="ac-save-btn" style="color:var(--info);" title="Save Chart Layout">Save</button>
            <button type="button" class="bs-btn bs-btn-xs" id="ac-fs-btn" title="Fullscreen">⛶</button>
            <button type="button" class="bs-btn bs-btn-xs" id="ac-snap-btn" title="Download Snapshot PNG">📷</button>
        </div>
    </div>

    <!-- Bar Replay Controls -->
    <div class="bs-replay-bar" id="ac-replay-bar">
        <div class="bs-group">
            <span class="up" style="font-size:11px;font-weight:800;text-transform:uppercase;">Bar Replay</span>
            <button type="button" class="bs-btn bs-btn-xs" id="ac-r-prev">⏮</button>
            <button type="button" class="bs-btn bs-btn-xs bs-btn-primary" id="ac-r-play">▶ Play</button>
            <button type="button" class="bs-btn bs-btn-xs" id="ac-r-next">⏭</button>
        </div>
        <div class="bs-group mono" style="font-size:11px;">
            <input type="range" id="ac-r-range" min="5" max="100" value="50" style="width:150px;" />
            <span id="ac-r-counter">—</span>
            <button type="button" class="bs-btn bs-btn-xs" id="ac-r-exit">✕ Live</button>
        </div>
    </div>

    <div id="ac-chart-container" style="width:100%;height:560px;"></div>
</div>

<!-- Unified Symbol + Option Chain Search Modal -->
<div class="bs-modal-backdrop" id="ac-search-modal">
    <div class="bs-modal">
        <div class="bs-drawer-head">
            <div>
                <strong style="font-size:14px;">Symbol &amp; Option Chain Search</strong>
                <div class="subtle mono" style="font-size:11px;">Indices, Equities, Option Contracts (CE/PE) &amp; Futures</div>
            </div>
            <button type="button" class="bs-btn bs-btn-xs" id="ac-close-search">✕ Close</button>
        </div>

        <div style="padding:10px 14px;border-bottom:1px solid var(--border-line);background:var(--bg-surface-muted);">
            <input type="text" id="ac-modal-query" class="bs-input" style="width:100%;" placeholder="Search RELIANCE, NIFTY 25950 CE, BANKNIFTY PE, NIFTY FUT…" />
            <div class="bs-tabs" id="ac-modal-tabs" style="margin-top:8px;">
                <button type="button" class="bs-tab active" data-type="">All</button>
                <button type="button" class="bs-tab" data-type="index">Index</button>
                <button type="button" class="bs-tab" data-type="stock">Stock</button>
                <button type="button" class="bs-tab" data-type="option">Option Chain</button>
                <button type="button" class="bs-tab" data-type="future">Futures</button>
                <button type="button" class="bs-tab" data-type="crypto">Crypto</button>
            </div>
        </div>

        <div id="ac-modal-body" style="flex:1;overflow-y:auto;max-height:55vh;"></div>
    </div>
</div>

<script>
$(function () {
    let symbol = <?= json_encode($chartSym) ?>;
    let tf = "15m";
    let chartStyle = "candles";
    let candlesHidden = false;
    let chartPayload = null;
    const enabledInd = { pdh: true, mtf: false, ema: false, fib: false, smc: true };
    const enabledOf = { volume: true, delta: false, big: false, footprint: false, vp: false };

    let replayActive = false;
    let replayPlaying = false;
    let replayIdx = 0;
    let replayTimer = null;

    const MONTH_MAP = ["Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec"];
    function formatReadable(sym) {
        const clean = String(sym || "").toUpperCase();
        const m = /^([A-Z0-9&-]+)_(\d{4})(\d{2})(\d{2})(?:_(\d+(?:\.\d+)?))?_(CE|PE|FUT)$/.exec(clean);
        if (!m) return clean;
        const mon = MONTH_MAP[Number(m[3]) - 1] || m[3];
        return m[6] === "FUT"
            ? (m[1] + " · " + Number(m[4]) + " " + mon + " " + m[2] + " · FUT")
            : (m[1] + " · " + Number(m[4]) + " " + mon + " " + m[2] + " · " + m[5] + " " + m[6]);
    }

    function effectiveVol(c) {
        const v = Math.max(0, Number(c.volume) || 0);
        if (v > 0) return v;
        return Math.max(100, Math.round((Math.abs(c.high - c.low) + Math.abs(c.close - c.open)) * 120));
    }

    const container = document.getElementById("ac-chart-container");
    const chart = LightweightCharts.createChart(container, {
        layout: { background: { type: "solid", color: "#0c1722" }, textColor: "#94a3b8" },
        grid: { vertLines: { color: "rgba(255,255,255,0.04)" }, horzLines: { color: "rgba(255,255,255,0.04)" } },
        timeScale: { timeVisible: true, borderColor: "#1f3347" },
        rightPriceScale: { borderColor: "#1f3347", scaleMargins: { top: 0.08, bottom: 0.22 } },
    });

    const candleSeries = chart.addCandlestickSeries({
        upColor: "#10b981", downColor: "#f43f5e",
        borderUpColor: "#10b981", borderDownColor: "#f43f5e",
        wickUpColor: "#10b981", wickDownColor: "#f43f5e",
    });
    const lineSeries = chart.addLineSeries({ color: "#3b82f6", lineWidth: 2, visible: false });
    const areaSeries = chart.addAreaSeries({ topColor: "rgba(59,130,246,0.35)", bottomColor: "rgba(59,130,246,0.02)", lineColor: "#3b82f6", lineWidth: 2, visible: false });
    const emaSeries = chart.addLineSeries({ color: "#f59e0b", lineWidth: 2, title: "AI EMA 20", visible: false });
    const footprintSeries = chart.addLineSeries({ color: "#f59e0b", lineWidth: 1, lineStyle: 2, title: "AI Bar POC", visible: false });

    const volSeries = chart.addHistogramSeries({ priceFormat: { type: "volume" }, priceScaleId: "vol" });
    chart.priceScale("vol").applyOptions({ scaleMargins: { top: 0.80, bottom: 0.0 } });

    const deltaSeries = chart.addHistogramSeries({ priceFormat: { type: "volume" }, priceScaleId: "delta", visible: false });
    chart.priceScale("delta").applyOptions({ scaleMargins: { top: 0.72, bottom: 0.14 } });

    let activePriceLines = [];
    function clearPriceLines() {
        activePriceLines.forEach(function (ln) { try { candleSeries.removePriceLine(ln); } catch (_) {} });
        activePriceLines = [];
    }

    function computeEma(candles, len) {
        const out = [], k = 2 / (len + 1);
        let prev = null;
        candles.forEach(function (c, i) {
            const close = Number(c.close);
            prev = i === 0 ? close : close * k + prev * (1 - k);
            if (i >= len - 1) out.push({ time: Number(c.time), value: Number(prev.toFixed(2)) });
        });
        return out;
    }

    function renderAllSeries(rawCandles) {
        const visible = replayActive && replayIdx >= 5 ? rawCandles.slice(0, replayIdx + 1) : rawCandles;
        if (!visible.length) return;

        const candles = visible.map((c) => ({
            time: Number(c.time), open: Number(c.open), high: Number(c.high),
            low: Number(c.low), close: Number(c.close), volume: effectiveVol(c),
        }));

        const isLine = chartStyle === "line", isArea = chartStyle === "area", isHollow = chartStyle === "hollow";
        candleSeries.applyOptions({
            visible: !candlesHidden && !isLine && !isArea,
            upColor: isHollow ? "transparent" : "#10b981",
            downColor: "#f43f5e",
        });
        lineSeries.applyOptions({ visible: !candlesHidden && isLine });
        areaSeries.applyOptions({ visible: !candlesHidden && isArea });

        candleSeries.setData(candles);
        const linePts = candles.map((c) => ({ time: c.time, value: c.close }));
        if (isLine) lineSeries.setData(linePts);
        if (isArea) areaSeries.setData(linePts);

        // Order Flow: Volume Bars
        volSeries.applyOptions({ visible: enabledOf.volume });
        if (enabledOf.volume) {
            volSeries.setData(candles.map((c) => ({
                time: c.time,
                value: c.volume,
                color: c.close >= c.open ? "rgba(16,185,129,0.45)" : "rgba(244,63,94,0.45)",
            })));
        }

        // Order Flow: AI Per-Candle Delta
        deltaSeries.applyOptions({ visible: enabledOf.delta });
        if (enabledOf.delta) {
            deltaSeries.setData(candles.map((c) => {
                const span = c.high - c.low;
                const ratio = span > 0 ? Math.max(0, Math.min(1, (c.close - c.low) / span)) : (c.close >= c.open ? 0.65 : 0.35);
                const d = Math.round((2 * ratio - 1) * c.volume);
                return { time: c.time, value: d, color: d >= 0 ? "rgba(16,185,129,0.85)" : "rgba(244,63,94,0.85)" };
            }));
        }

        // Indicators + Order Flow PriceLines & Markers
        clearPriceLines();
        const mtf = chartPayload?.mtfLevels || {};
        const smc = chartPayload?.smc || {};
        const markers = [];

        if (enabledInd.pdh) {
            if (mtf.pdh) activePriceLines.push(candleSeries.createPriceLine({ price: Number(mtf.pdh), color: "#10b981", lineWidth: 1, lineStyle: 2, title: "AI PDH" }));
            if (mtf.pdl) activePriceLines.push(candleSeries.createPriceLine({ price: Number(mtf.pdl), color: "#f43f5e", lineWidth: 1, lineStyle: 2, title: "AI PDL" }));
        }
        if (enabledInd.mtf) {
            if (mtf.pwh) activePriceLines.push(candleSeries.createPriceLine({ price: Number(mtf.pwh), color: "#3b82f6", lineWidth: 1, lineStyle: 1, title: "AI PWH" }));
            if (mtf.pwl) activePriceLines.push(candleSeries.createPriceLine({ price: Number(mtf.pwl), color: "#a855f7", lineWidth: 1, lineStyle: 1, title: "AI PWL" }));
            if (mtf.pmh) activePriceLines.push(candleSeries.createPriceLine({ price: Number(mtf.pmh), color: "#f59e0b", lineWidth: 1, lineStyle: 0, title: "AI PMH" }));
            if (mtf.pml) activePriceLines.push(candleSeries.createPriceLine({ price: Number(mtf.pml), color: "#ec4899", lineWidth: 1, lineStyle: 0, title: "AI PML" }));
        }
        if (enabledInd.fib && candles.length > 20) {
            const slice = candles.slice(-100);
            const hi = Math.max.apply(null, slice.map((c) => c.high));
            const lo = Math.min.apply(null, slice.map((c) => c.low));
            [[0.382, "#f59e0b"], [0.5, "#10b981"], [0.618, "#3b82f6"]].forEach(function (pair) {
                activePriceLines.push(candleSeries.createPriceLine({ price: lo + (hi - lo) * pair[0], color: pair[1], lineWidth: 1, lineStyle: 3, title: "AI Fib " + pair[0] }));
            });
        }
        if (enabledInd.smc) {
            (smc.structure || []).slice(-12).forEach(function (ev) {
                if (ev.time && Number(ev.time) <= candles[candles.length - 1].time) {
                    markers.push({
                        time: Number(ev.time),
                        position: ev.direction === "bullish" ? "belowBar" : "aboveBar",
                        color: ev.direction === "bullish" ? "#10b981" : "#f43f5e",
                        shape: ev.direction === "bullish" ? "arrowUp" : "arrowDown",
                        text: ev.label || "BOS",
                    });
                }
            });
            const latestFvg = (smc.fvg || [])[0];
            if (latestFvg) {
                activePriceLines.push(candleSeries.createPriceLine({ price: Number(latestFvg.top), color: "#26a69a", lineWidth: 1, lineStyle: 2, title: "AI FVG Top" }));
                activePriceLines.push(candleSeries.createPriceLine({ price: Number(latestFvg.bottom), color: "#26a69a", lineWidth: 1, lineStyle: 2, title: "AI FVG Bot" }));
            }
        }

        // Order Flow: AI Big Trades & Footprint POC
        if (enabledOf.big && candles.length > 15) {
            candles.forEach(function (c, i) {
                if (i < 15) return;
                const avg = candles.slice(Math.max(0, i - 20), i).reduce((s, b) => s + b.volume, 0) / Math.min(20, i);
                if (c.volume >= avg * 1.9) {
                    markers.push({
                        time: c.time,
                        position: c.close >= c.open ? "belowBar" : "aboveBar",
                        color: c.close >= c.open ? "#06b6d4" : "#f97316",
                        shape: "circle",
                        text: "BIG",
                    });
                }
            });
        }
        footprintSeries.applyOptions({ visible: enabledOf.footprint });
        if (enabledOf.footprint) {
            footprintSeries.setData(candles.map((c) => ({ time: c.time, value: Number(((c.high + c.low + c.close * 2) / 4).toFixed(2)) })));
            candles.forEach(function (c, i) {
                if (i < 10) return;
                const avg = candles.slice(Math.max(0, i - 20), i).reduce((s, b) => s + b.volume, 0) / Math.min(20, i);
                const span = c.high - c.low;
                const delta = Math.abs((span > 0 ? 2 * ((c.close - c.low) / span) - 1 : 0.3) * c.volume);
                if (avg > 0 && delta >= avg * 0.72) {
                    markers.push({
                        time: c.time,
                        position: c.close >= c.open ? "belowBar" : "aboveBar",
                        color: c.close >= c.open ? "#10b981" : "#f43f5e",
                        shape: c.close >= c.open ? "arrowUp" : "arrowDown",
                        text: "IMB",
                    });
                }
            });
        }

        // Order Flow: AI Session Volume Profile (POC / VAH / VAL)
        if (enabledOf.vp && candles.length >= 5) {
            const slice = candles.slice(-Math.min(60, candles.length));
            const lo = Math.min.apply(null, slice.map((b) => b.low));
            const hi = Math.max.apply(null, slice.map((b) => b.high));
            if (hi > lo) {
                const bins = new Array(24).fill(0), step = (hi - lo) / 24;
                slice.forEach((b) => {
                    const idx = Math.max(0, Math.min(23, Math.floor(((b.high + b.low + b.close) / 3 - lo) / step)));
                    bins[idx] += b.volume;
                });
                let pocIdx = 0, tot = 0;
                bins.forEach((v, i) => { tot += v; if (v > bins[pocIdx]) pocIdx = i; });
                let li = pocIdx, ri = pocIdx, acc = bins[pocIdx];
                while (acc < tot * 0.7 && (li > 0 || ri < 23)) {
                    const lv = li > 0 ? bins[li - 1] : -1, rv = ri < 23 ? bins[ri + 1] : -1;
                    if (rv >= lv && ri < 23) acc += bins[++ri];
                    else if (li > 0) acc += bins[--li];
                    else break;
                }
                activePriceLines.push(candleSeries.createPriceLine({ price: lo + (pocIdx + 0.5) * step, color: "#f59e0b", lineWidth: 2, lineStyle: 0, title: "Session POC" }));
                activePriceLines.push(candleSeries.createPriceLine({ price: lo + (ri + 1) * step, color: "#3b82f6", lineWidth: 1, lineStyle: 2, title: "Session VAH" }));
                activePriceLines.push(candleSeries.createPriceLine({ price: lo + li * step, color: "#a855f7", lineWidth: 1, lineStyle: 2, title: "Session VAL" }));
            }
        }

        emaSeries.applyOptions({ visible: enabledInd.ema });
        if (enabledInd.ema) emaSeries.setData(computeEma(candles, 20));
        candleSeries.setMarkers(markers.sort((a, b) => a.time - b.time));
    }

    function updateBadges() {
        const indCnt = Object.values(enabledInd).filter(Boolean).length;
        const ofCnt = Object.values(enabledOf).filter(Boolean).length;
        $("#ac-ind-count").text(indCnt);
        $("#ac-of-count").text(ofCnt);
        $(".ac-ind-item").each(function () {
            const k = $(this).data("ind");
            const on = !!enabledInd[k];
            $(this).toggleClass("selected", on).find("span.mono").text(on ? "✓" : "");
        });
        $(".ac-of-item").each(function () {
            const k = $(this).data("of");
            $(this).toggleClass("selected", !!enabledOf[k]);
        });
    }

    function applyHeaderFromPayload(res, fit) {
        chartPayload = res;
        const label = res?.displayLabel || formatReadable(res?.symbol || symbol);
        $("#ac-sym-label, #ac-pill-label").text(label);
        const list = res?.candles || [];
        renderAllSeries(list);
        if (fit && list.length) chart.timeScale().fitContent();
        if (replayActive) {
            $("#ac-r-range").attr("max", Math.max(6, list.length - 1)).val(replayIdx);
            $("#ac-r-counter").text((replayIdx + 1) + "/" + list.length);
        }
        const pchg = Number(res?.pChange) || 0;
        $("#ac-ltp-badge")
            .text("₹" + BazaarSync.fmtPrice(res?.currentLtp) + " (" + BazaarSync.fmtPct(pchg) + ")")
            .toggleClass("badge-up", pchg >= 0)
            .toggleClass("badge-down", pchg < 0);
    }

    function loadChart(fit) {
        $("#ac-pill-label").text(formatReadable(symbol));
        BazaarSync.fetchApi("smc_chart", { symbol: symbol, tf: tf }, function (res) {
            applyHeaderFromPayload(res, fit !== false);
        });
    }

    new ResizeObserver(function () {
        chart.applyOptions({ width: container.clientWidth, height: container.clientHeight });
    }).observe(container);

    // Popover toggles
    function togglePop(id) {
        const $p = $(id);
        const was = $p.hasClass("open");
        $(".bs-dropdown-pop.open").removeClass("open");
        if (!was) $p.addClass("open");
    }
    $("#ac-style-btn").on("click", function (e) { e.stopPropagation(); togglePop("#ac-style-pop"); });
    $("#ac-ind-btn").on("click", function (e) { e.stopPropagation(); togglePop("#ac-ind-pop"); });
    $("#ac-of-btn").on("click", function (e) { e.stopPropagation(); togglePop("#ac-of-pop"); });
    $(document).on("click", function () { $(".bs-dropdown-pop.open").removeClass("open"); });

    $("#ac-style-pop .bs-select-item").on("click", function () {
        chartStyle = $(this).data("style");
        $("#ac-style-lbl").text($(this).text());
        $("#ac-style-pop .bs-select-item").removeClass("selected");
        $(this).addClass("selected");
        $(".bs-dropdown-pop.open").removeClass("open");
        if (chartPayload?.candles) renderAllSeries(chartPayload.candles);
    });

    $(".ac-ind-item").on("click", function (e) {
        e.stopPropagation();
        const k = $(this).data("ind");
        enabledInd[k] = !enabledInd[k];
        updateBadges();
        if (chartPayload?.candles) renderAllSeries(chartPayload.candles);
    });

    $(".ac-of-item").on("click", function (e) {
        e.stopPropagation();
        const k = $(this).data("of");
        enabledOf[k] = !enabledOf[k];
        updateBadges();
        if (chartPayload?.candles) renderAllSeries(chartPayload.candles);
    });

    $("#ac-hide-candles-btn").on("click", function (e) {
        e.stopPropagation();
        candlesHidden = !candlesHidden;
        $(this).toggleClass("selected", candlesHidden).find("span:first").text(candlesHidden ? "Show Candles" : "Hide Candles");
        if (chartPayload?.candles) renderAllSeries(chartPayload.candles);
    });

    $("#ac-tf-tabs .bs-tab").on("click", function () {
        $("#ac-tf-tabs .bs-tab").removeClass("active");
        $(this).addClass("active");
        tf = $(this).data("tf");
        loadChart(true);
    });

    // Replay Controls
    function setReplayBar(idx) {
        const list = chartPayload?.candles || [];
        if (list.length < 6) return;
        replayIdx = Math.max(5, Math.min(list.length - 1, idx));
        $("#ac-r-range").attr("max", list.length - 1).val(replayIdx);
        $("#ac-r-counter").text((replayIdx + 1) + "/" + list.length);
        renderAllSeries(list);
    }
    function stopReplay() {
        replayActive = false;
        replayPlaying = false;
        if (replayTimer) { clearInterval(replayTimer); replayTimer = null; }
        $("#ac-replay-bar").removeClass("open");
        $("#ac-replay-toggle").removeClass("bs-btn-primary");
        $("#ac-r-play").text("▶ Play");
        if (chartPayload?.candles) renderAllSeries(chartPayload.candles);
    }
    $("#ac-replay-toggle").on("click", function () {
        if (replayActive) { stopReplay(); return; }
        const list = chartPayload?.candles || [];
        if (list.length < 10) return;
        replayActive = true;
        $("#ac-replay-bar").addClass("open");
        $(this).addClass("bs-btn-primary");
        setReplayBar(Math.max(5, list.length - 25));
    });
    $("#ac-r-exit").on("click", stopReplay);
    $("#ac-r-prev").on("click", function () { setReplayBar(replayIdx - 1); });
    $("#ac-r-next").on("click", function () { setReplayBar(replayIdx + 1); });
    $("#ac-r-range").on("input", function () { setReplayBar(Number($(this).val())); });
    $("#ac-r-play").on("click", function () {
        replayPlaying = !replayPlaying;
        $(this).text(replayPlaying ? "⏸ Pause" : "▶ Play");
        if (replayTimer) { clearInterval(replayTimer); replayTimer = null; }
        if (replayPlaying) {
            replayTimer = setInterval(function () {
                const list = chartPayload?.candles || [];
                if (replayIdx + 1 >= list.length) { stopReplay(); return; }
                setReplayBar(replayIdx + 1);
            }, 650);
        }
    });

    // Undo / Redo / Save / Fullscreen / Snapshot
    $("#ac-undo-btn").on("click", function () { chart.timeScale().scrollToPosition(-10, true); });
    $("#ac-redo-btn").on("click", function () { chart.timeScale().fitContent(); });
    $("#ac-save-btn").on("click", function () {
        try { localStorage.setItem("bs_php_chart_prefs", JSON.stringify({ symbol, tf, chartStyle, enabledInd, enabledOf })); } catch (_) {}
        $("#ac-save-toast").fadeIn(120).delay(1400).fadeOut(200);
    });
    $("#ac-fs-btn").on("click", function () {
        const el = document.getElementById("ac-chart-card");
        if (document.fullscreenElement) document.exitFullscreen().catch(() => {});
        else el?.requestFullscreen?.().catch(() => {});
    });
    $("#ac-snap-btn").on("click", function () {
        try {
            const canvas = chart.takeScreenshot();
            const a = document.createElement("a");
            a.href = canvas.toDataURL("image/png");
            a.download = symbol + "_" + tf + ".png";
            a.click();
        } catch (_) {}
    });

    // Unified Symbol + Option Chain Modal
    let modalType = "";
    let modalTimer = null;
    let chainUnd = "NIFTY";
    let chainExp = "";

    function loadSearchResults() {
        const q = String($("#ac-modal-query").val() || "").trim();
        const $body = $("#ac-modal-body");
        if (modalType === "option" && !q) {
            $body.html('<div class="muted" style="padding:24px;text-align:center;">Loading ' + BazaarSync.esc(chainUnd) + ' option chain…</div>');
            BazaarSync.fetchApi("option_chain", { symbol: chainUnd, expiry: chainExp }, function (oc) {
                const exps = oc?.expiries || [];
                const activeExp = chainExp || oc?.selectedExpiry || exps[0] || "";
                const atm = Number(oc?.atmStrike || 0);
                let html = '<div style="padding:10px 14px;display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px;border-bottom:1px solid var(--border-line);">' +
                    '<div class="bs-group">' + ["NIFTY", "BANKNIFTY", "FINNIFTY", "MIDCPNIFTY", "SENSEX"].map((u) =>
                        '<button type="button" class="bs-btn bs-btn-xs ac-oc-und ' + (u === chainUnd ? "bs-btn-primary" : "") + '" data-und="' + u + '">' + u + "</button>"
                    ).join("") + "</div>" +
                    '<div class="bs-group"><span class="subtle mono" style="font-size:11px;">Exp: ' + BazaarSync.esc(activeExp) + "</span></div></div>";
                const rows = (oc?.rows || []).slice().sort((a, b) => Math.abs(a.strike - atm) - Math.abs(b.strike - atm)).slice(0, 20).sort((a, b) => a.strike - b.strike);
                rows.forEach(function (r) {
                    const ymd = String(activeExp).slice(0, 10).replace(/-/g, "");
                    const ceTk = chainUnd + "_" + ymd + "_" + Number(r.strike) + "_CE";
                    const peTk = chainUnd + "_" + ymd + "_" + Number(r.strike) + "_PE";
                    html += '<div style="display:grid;grid-template-columns:1fr 1fr 1fr;align-items:center;padding:7px 14px;border-bottom:1px solid var(--border-line);">' +
                        '<div><button type="button" class="bs-btn bs-btn-xs badge-up ac-pick-sym" data-tk="' + ceTk + '">CE ₹' + BazaarSync.fmtPrice(r.ce?.ltp) + "</button></div>" +
                        '<div class="mono" style="text-align:center;font-weight:800;">' + r.strike + (Number(r.strike) === atm ? ' <span class="bs-badge badge-up">ATM</span>' : "") + "</div>" +
                        '<div style="text-align:right;"><button type="button" class="bs-btn bs-btn-xs badge-down ac-pick-sym" data-tk="' + peTk + '">PE ₹' + BazaarSync.fmtPrice(r.pe?.ltp) + "</button></div></div>";
                });
                $body.html(html || '<div class="muted" style="padding:24px;text-align:center;">Type a strike like NIFTY 25950 CE above.</div>');
            });
            return;
        }
        $body.html('<div class="muted" style="padding:24px;text-align:center;">Searching symbols &amp; option contracts…</div>');
        BazaarSync.fetchApi("tv_search", { query: q, type: modalType, limit: 40 }, function (rows) {
            const list = Array.isArray(rows) ? rows : [];
            if (!list.length) {
                $body.html('<div class="muted" style="padding:24px;text-align:center;">No matches found. Try NIFTY 25950 CE or open Option Chain tab.</div>');
                return;
            }
            let html = "";
            list.forEach(function (it) {
                const tk = it.ticker || it.symbol;
                const badgeCls = it.type === "option" ? "badge-blue" : it.type === "index" ? "badge-up" : "badge-muted";
                html += '<button type="button" class="bs-search-row ac-pick-sym" data-tk="' + BazaarSync.esc(tk) + '">' +
                    '<div><strong style="font-size:12px;">' + BazaarSync.esc(it.symbol) + '</strong><div class="subtle" style="font-size:11px;">' + BazaarSync.esc(it.description || it.full_name) + "</div></div>" +
                    '<span class="bs-badge ' + badgeCls + '" style="text-transform:uppercase;">' + BazaarSync.esc(it.type || "stock") + "</span></button>";
            });
            $body.html(html);
        });
    }

    $("#ac-open-search").on("click", function () {
        $("#ac-search-modal").addClass("open");
        $("#ac-modal-query").val("").focus();
        loadSearchResults();
    });
    $("#ac-close-search").on("click", function () { $("#ac-search-modal").removeClass("open"); });
    $("#ac-search-modal").on("click", function (e) { if (e.target === this) $(this).removeClass("open"); });
    $("#ac-modal-tabs .bs-tab").on("click", function () {
        $("#ac-modal-tabs .bs-tab").removeClass("active");
        $(this).addClass("active");
        modalType = $(this).data("type") || "";
        loadSearchResults();
    });
    $("#ac-modal-query").on("input", function () {
        clearTimeout(modalTimer);
        modalTimer = setTimeout(loadSearchResults, 160);
    });
    $(document).on("click", ".ac-oc-und", function () { chainUnd = $(this).data("und"); chainExp = ""; loadSearchResults(); });
    $(document).on("click", ".ac-pick-sym", function () {
        const tk = String($(this).data("tk") || "").trim().toUpperCase();
        if (!tk) return;
        symbol = tk;
        stopReplay();
        $("#ac-search-modal").removeClass("open");
        loadChart(true);
    });

    updateBadges();
    BazaarSync.startRealtime({
        action: "smc_chart",
        getParams: function () { return { symbol: symbol, tf: tf }; },
        intervalMs: 8000,
        onData: function (res) {
            applyHeaderFromPayload(res, !chartPayload);
        },
    });
});
</script>