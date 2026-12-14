/* BazaarSync PHP Real-Time Transport (WebSocket / SSE / jQuery AJAX) & Helpers */
(function ($) {
    "use strict";

    const cfg = window.BAZAAR_CONFIG || {
        proxyUrl: "api/proxy.php",
        streamUrl: "api/stream.php",
        wsUrl: "",
        refreshMs: 5000,
    };

    const BAZAAR = {
        paused: false,
        timerId: null,
        countdownId: null,
        secondsLeft: Math.round((cfg.refreshMs || 5000) / 1000),
        sse: null,
        ws: null,

        fmtPrice(v) {
            const n = Number(v);
            if (!Number.isFinite(n)) return "—";
            return n.toLocaleString("en-IN", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },

        fmtPct(v) {
            const n = Number(v);
            if (!Number.isFinite(n)) return "0.00%";
            return (n >= 0 ? "+" : "") + n.toFixed(2) + "%";
        },

        esc(str) {
            return String(str ?? "")
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;");
        },

        _logoErr(img, altUrl, txt) {
            if (!img.dataset.tried && altUrl) {
                img.dataset.tried = "1";
                img.src = altUrl;
                return;
            }
            const box = img.parentNode;
            if (box) {
                box.classList.add("is-fallback");
                box.textContent = txt || "•";
            }
        },

        logoHtml(symbol) {
            const raw = String(symbol || "").toUpperCase();
            const clean = raw.replace(/[^A-Z0-9]/g, "");
            const isIndex = /^(NIFTY|BANKNIFTY|FINNIFTY|MIDCPNIFTY|NIFTYNXT50|SENSEX|BANKEX|INDIAVIX|CNX)/.test(clean) || raw.indexOf(" ") !== -1;
            const fallbackTxt = clean.slice(0, 2) || "BZ";
            if (isIndex) {
                return '<span class="bs-logo-box is-fallback">' + BAZAAR.esc(fallbackTxt) + "</span>";
            }
            const aliases = {
                M_M: "M&M",
                GVT_D: "GVT&D",
                BAJAJ_AUTO: "BAJAJ-AUTO",
                NAM_INDIA: "NAM-INDIA",
                TMPV: "TATAMOTORS",
                LTM: "LTIM",
                ICICILIFE: "ICICIPRULI",
            };
            const sym = aliases[raw] || raw;
            const dhan = "https://images.dhan.co/symbol/" + encodeURIComponent(sym) + ".png";
            const groww = "https://assets-netstorage.groww.in/stock-assets/logos2/" + encodeURIComponent(sym) + ".png";
            return (
                '<span class="bs-logo-box">' +
                '<img src="' + dhan + '" alt="' + BAZAAR.esc(sym) + '" loading="lazy" ' +
                'onload="if(this.naturalWidth===0){BazaarSync._logoErr(this,\'' + groww + '\',\'' + BAZAAR.esc(fallbackTxt) + '\');}" ' +
                'onerror="BazaarSync._logoErr(this,\'' + groww + '\',\'' + BAZAAR.esc(fallbackTxt) + '\');" />' +
                "</span>"
            );
        },

        aiChartUrl(symbol, mode) {
            const m = mode ? "&mode=" + encodeURIComponent(mode) : "";
            return "index.php?page=ai-chart&symbol=" + encodeURIComponent(symbol) + m;
        },

        fetchApi(action, params, onOk, onErr) {
            return $.ajax({
                url: cfg.proxyUrl,
                method: "GET",
                dataType: "json",
                data: Object.assign({ action: action }, params || {}),
                timeout: 15000,
            })
                .done(function (data) {
                    if (typeof onOk === "function") onOk(data);
                })
                .fail(function (xhr) {
                    const msg =
                        (xhr.responseJSON && xhr.responseJSON.error) ||
                        "Failed to load live feed (HTTP " + (xhr.status || "network") + ")";
                    if (typeof onErr === "function") onErr(msg);
                });
        },

        setStreamBadge(modeText, isPaused) {
            const $dot = $("#bs-live-dot");
            const $label = $("#bs-live-text");
            if (isPaused) {
                $dot.addClass("paused");
                $label.text("PAUSED");
            } else {
                $dot.removeClass("paused");
                $label.text(modeText + " · " + BAZAAR.secondsLeft + "s");
            }
        },

        startRealtime(options) {
            const opts = options || {};
            const action = opts.action;
            const getParams = opts.getParams || function () { return {}; };
            const onData = opts.onData;
            const onError = opts.onError;
            const intervalMs = opts.intervalMs || cfg.refreshMs || 5000;
            const periodSec = Math.max(2, Math.round(intervalMs / 1000));
            let currentMode = "LIVE AJAX";
            let inflightXhr = null;

            function triggerFetch() {
                if (BAZAAR.paused) return;
                if (inflightXhr && inflightXhr.readyState !== 4) return;
                BAZAAR.secondsLeft = periodSec;
                inflightXhr = BAZAAR.fetchApi(action, getParams(), function (res) {
                    inflightXhr = null;
                    onData(res);
                    BAZAAR.setStreamBadge(currentMode, false);
                }, function (msg) {
                    inflightXhr = null;
                    if (typeof onError === "function" && String(msg).indexOf("abort") === -1) {
                        onError(msg);
                    }
                });
            }

            function cleanupConnections() {
                if (BAZAAR.sse) {
                    try { BAZAAR.sse.close(); } catch (_) {}
                    BAZAAR.sse = null;
                }
                if (BAZAAR.ws) {
                    try { BAZAAR.ws.close(); } catch (_) {}
                    BAZAAR.ws = null;
                }
                if (inflightXhr && inflightXhr.readyState !== 4) {
                    try { inflightXhr.abort(); } catch (_) {}
                    inflightXhr = null;
                }
            }
            window.addEventListener("pagehide", cleanupConnections);
            window.addEventListener("beforeunload", cleanupConnections);

            // Optional WebSocket push stream if configured
            if (cfg.wsUrl) {
                try {
                    BAZAAR.ws = new WebSocket(cfg.wsUrl);
                    BAZAAR.ws.onopen = function () {
                        currentMode = "LIVE WS";
                        BAZAAR.setStreamBadge(currentMode, false);
                        BAZAAR.ws.send(JSON.stringify({ subscribe: action, params: getParams() }));
                    };
                    BAZAAR.ws.onmessage = function (ev) {
                        if (BAZAAR.paused) return;
                        try {
                            const payload = JSON.parse(ev.data);
                            if (payload) onData(payload);
                        } catch (_) {}
                    };
                } catch (_) {}
            } else if (opts.enableSse && typeof window.EventSource !== "undefined") {
                // Real-time Server-Sent Events via PHP stream.php
                const qs = $.param(Object.assign({ action: action }, getParams()));
                try {
                    BAZAAR.sse = new EventSource(cfg.streamUrl + "?" + qs);
                    BAZAAR.sse.addEventListener("tick", function (ev) {
                        if (BAZAAR.paused) return;
                        currentMode = "LIVE SSE";
                        BAZAAR.secondsLeft = periodSec;
                        try {
                            onData(JSON.parse(ev.data));
                            BAZAAR.setStreamBadge(currentMode, false);
                        } catch (_) {}
                    });
                } catch (_) {}
            }

            triggerFetch();

            BAZAAR.countdownId = setInterval(function () {
                if (BAZAAR.paused) return;
                BAZAAR.secondsLeft -= 1;
                if (BAZAAR.secondsLeft <= 0) {
                    triggerFetch();
                } else {
                    BAZAAR.setStreamBadge(currentMode, false);
                }
            }, 1000);

            $("#bs-live-pill").off("click").on("click", function () {
                BAZAAR.paused = !BAZAAR.paused;
                BAZAAR.setStreamBadge(currentMode, BAZAAR.paused);
                if (!BAZAAR.paused) triggerFetch();
            });

            return {
                refreshNow: triggerFetch,
            };
        },

        // Bind BazaarSync themed custom dropdowns
        initSelects(scope) {
            const $root = scope ? $(scope) : $(document);
            $root.find(".bs-select-wrap").each(function () {
                const $wrap = $(this);
                if ($wrap.data("bound")) return;
                $wrap.data("bound", true);

                $wrap.find(".bs-select-trigger").on("click", function (e) {
                    e.stopPropagation();
                    const wasOpen = $wrap.hasClass("open");
                    $(".bs-select-wrap.open").removeClass("open");
                    if (!wasOpen) $wrap.addClass("open");
                });

                $wrap.on("click", ".bs-select-item", function (e) {
                    e.stopPropagation();
                    const $item = $(this);
                    const val = String($item.data("value"));
                    const label = $item.text().trim();
                    $wrap.find(".bs-select-item").removeClass("selected");
                    $item.addClass("selected");
                    $wrap.find(".bs-select-label").text(label);
                    $wrap.removeClass("open").data("value", val).trigger("bs:change", [val, label]);
                });
            });
        },

        setSelectValue($wrap, val) {
            const $match = $wrap.find('.bs-select-item[data-value="' + String(val).replace(/"/g, '\\"') + '"]');
            if ($match.length) {
                $wrap.find(".bs-select-item").removeClass("selected");
                $match.addClass("selected");
                $wrap.find(".bs-select-label").text($match.text().trim());
                $wrap.data("value", val);
            }
        },
    };

    $(document).on("click", function () {
        $(".bs-select-wrap.open").removeClass("open");
    });

    window.BazaarSync = BAZAAR;
})(jQuery);
