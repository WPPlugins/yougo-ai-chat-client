(function () {
    if (window.__YGM_CHAT_WIDGET_MOUNTED__) return;
    var cfg = window.YGM_CLIENT_WIDGET_CFG;
    if (!cfg || !cfg.appUrl) return;
    window.__YGM_CHAT_WIDGET_MOUNTED__ = true;

    var APP_URL = String(cfg.appUrl);
    var BOT_NAME = String(cfg.botName || 'YouGo AI');
    var INVITATION_TEXT = String(cfg.invitationText || ('Chat with ' + BOT_NAME));
    var HAS_MANUAL_OVERRIDE = Boolean(cfg.hasManualOverride);
    var BUBBLE_BG = String(cfg.bubbleBg || '#0099cc');
    var openRadiusPx = typeof cfg.openRadiusPx === 'number' ? Math.max(0, Math.min(32, Math.round(cfg.openRadiusPx))) : 24;
    var desktopWidth = Number(cfg.desktopWidth) || 400;
    var desktopHeight = Number(cfg.desktopHeight) || 740;
    var allowDesktopResize = cfg.allowDesktopResize !== false;
    var widgetPosition = String(cfg.widgetPosition || 'bottom-right');
    var offsetX = Number(cfg.offsetX);
    if (isNaN(offsetX)) offsetX = 24;
    var offsetY = Number(cfg.offsetY);
    if (isNaN(offsetY)) offsetY = 24;
    var ENABLE_PAGE_CONTEXT = cfg.enablePageContext === true;
    var ENABLE_FRONTEND_ANALYTICS = cfg.enableFrontendAnalytics === true;

    function applyPlacementStyles(el) {
        if (!el) return;
        var isLeft = widgetPosition === 'bottom-left' || widgetPosition === 'top-left';
        var isTop = widgetPosition === 'top-right' || widgetPosition === 'top-left';
        el.style.setProperty(isTop ? 'top' : 'bottom', offsetY + 'px', 'important');
        el.style.setProperty(isTop ? 'bottom' : 'top', 'auto', 'important');
        el.style.setProperty(isLeft ? 'left' : 'right', offsetX + 'px', 'important');
        el.style.setProperty(isLeft ? 'right' : 'left', 'auto', 'important');
    }

    var LAUNCHER_PRESETS = {
        gold_ring: { w: 80, h: 80, r: '50%', border: '1px solid rgba(212, 175, 55, 0.35)', shadow: '0 4px 15px rgba(0,0,0,0.18)', br: '12px', att: 'detached_pointer', ov: 0, bb: '1px solid rgba(212, 175, 55, 0.3)' },
        neon_pulse: { w: 84, h: 84, r: '50%', border: '1px solid rgba(56, 189, 248, 0.65)', shadow: '0 0 24px rgba(56, 189, 248, 0.35)', br: '14px', att: 'detached_pointer', ov: 0, bb: '1px solid rgba(56, 189, 248, 0.4)' },
        glass_minimal: { w: 76, h: 76, r: '50%', border: '1px solid rgba(255, 255, 255, 0.28)', shadow: '0 8px 30px rgba(15, 23, 42, 0.25)', br: '16px', att: 'detached_pointer', ov: 0, bb: '1px solid rgba(255, 255, 255, 0.25)' },
        square_badge: { w: 80, h: 80, r: '20px', border: '1px solid rgba(148, 163, 184, 0.4)', shadow: '0 10px 25px rgba(0,0,0,0.22)', br: '10px', att: 'detached_pointer', ov: 0, bb: '1px solid rgba(148, 163, 184, 0.35)' },
        pill_cta: { w: 88, h: 88, r: '28px', border: '2px solid rgba(212, 175, 55, 0.5)', shadow: '0 12px 28px rgba(0,0,0,0.28)', br: '9999px', att: 'detached_pointer', ov: 0, bb: '1px solid rgba(212, 175, 55, 0.4)' },
        behind_slide_pill: { w: 80, h: 80, r: '50%', border: '2px solid rgba(255, 255, 255, 0.92)', shadow: '0 10px 26px rgba(15, 23, 42, 0.28)', br: '9999px', att: 'tucked_behind', ov: 34, bb: '1px solid rgba(255, 255, 255, 0.22)' },
        connected_capsule_dock: { w: 76, h: 76, r: '50%', border: '2px solid rgba(255, 255, 255, 0.92)', shadow: '0 8px 24px rgba(15, 23, 42, 0.28)', br: '9999px', att: 'connected_dock', ov: 38, bb: '2px solid rgba(255, 255, 255, 0.85)' },
        behind_ribbon_tab: { w: 82, h: 82, r: '24px', border: '2px solid rgba(212, 175, 55, 0.65)', shadow: '0 12px 28px rgba(15, 23, 42, 0.28)', br: '12px 0 0 12px', att: 'emerging_ribbon', ov: 26, bb: '1px solid rgba(212, 175, 55, 0.55)' },
        connected_speech_wing: { w: 80, h: 80, r: '50%', border: '2px solid rgba(255, 255, 255, 0.72)', shadow: '0 10px 28px rgba(15, 23, 42, 0.24)', br: '22px 22px 6px 22px', att: 'connected_wing', ov: 18, bb: '1px solid rgba(255, 255, 255, 0.28)' },
        squircle_halo: { w: 82, h: 82, r: '26px', border: '2px solid rgba(255, 255, 255, 0.72)', shadow: '0 14px 32px rgba(15, 23, 42, 0.28)', br: '14px', att: 'detached_pointer', ov: 0, bb: '1px solid rgba(255, 255, 255, 0.28)' },
        editorial_architect: { w: 78, h: 78, r: '10px', border: '1.5px solid rgba(226, 232, 240, 0.58)', shadow: '0 12px 24px rgba(15, 23, 42, 0.26)', br: '6px', att: 'detached_pointer', ov: 0, bb: '1px solid rgba(226, 232, 240, 0.35)' }
    };
    var activeLauncherStyleKey = 'gold_ring';
    var activePreset = LAUNCHER_PRESETS.gold_ring;

    function setInvitationText(el, text) {
        if (!el || !text) return;
        el.textContent = text;
        if (activePreset.att === 'detached_pointer') {
            var isLeftSide = widgetPosition === 'bottom-left' || widgetPosition === 'top-left';
            var arrow = document.createElement('div');
            arrow.setAttribute('data-ygm-bubble-arrow', '1');
            arrow.style.position = 'absolute';
            arrow.style.top = '50%';
            arrow.style.transform = 'translateY(-50%)';
            arrow.style.border = '8px solid transparent';
            if (isLeftSide) {
                arrow.style.right = '100%';
                arrow.style.borderRightColor = BUBBLE_BG;
            } else {
                arrow.style.left = '100%';
                arrow.style.borderLeftColor = BUBBLE_BG;
            }
            el.appendChild(arrow);
        }
    }

    function applyLauncherPresetToClosedFrame(containerEl, invitationEl, iframeEl) {
        if (!containerEl || !activePreset) return;
        var isLeftSide = widgetPosition === 'bottom-left' || widgetPosition === 'top-left';
        var isConnected = activePreset.att !== 'detached_pointer';
        var ov = isConnected ? Math.max(12, Math.min(Math.round(activePreset.w * 0.55), activePreset.ov || 32)) : 0;

        containerEl.setAttribute('data-launcher-style', activeLauncherStyleKey);
        containerEl.style.width = activePreset.w + 'px';
        containerEl.style.height = activePreset.h + 'px';
        containerEl.style.borderRadius = activePreset.r;
        containerEl.style.border = activePreset.border;
        containerEl.style.boxShadow = activePreset.shadow;
        containerEl.style.overflow = 'visible';
        if (iframeEl) {
            iframeEl.style.borderRadius = activePreset.r;
            iframeEl.style.position = 'relative';
            iframeEl.style.zIndex = '2';
        }
        if (invitationEl) {
            var resolvedBr = activePreset.att === 'emerging_ribbon'
                ? (isLeftSide ? '0 12px 12px 0' : '12px 0 0 12px')
                : (activePreset.att === 'connected_wing'
                    ? (isLeftSide ? '22px 22px 22px 6px' : '22px 22px 6px 22px')
                    : activePreset.br);
            var targetH = activePreset.att === 'connected_dock' ? Math.max(54, activePreset.h - 14) : 44;
            invitationEl.style.borderRadius = resolvedBr;
            invitationEl.style.border = activePreset.bb || '1px solid rgba(212, 175, 55, 0.3)';
            invitationEl.style.zIndex = isConnected ? '1' : '1000001';
            invitationEl.style.minHeight = activePreset.att === 'connected_dock' ? (targetH + 'px') : '';
            invitationEl.style.display = activePreset.att === 'connected_dock' ? 'flex' : '';
            invitationEl.style.alignItems = activePreset.att === 'connected_dock' ? 'center' : '';
            if (isLeftSide) {
                invitationEl.style.left = (isConnected ? (activePreset.w - ov) : (activePreset.w + 10)) + 'px';
                invitationEl.style.right = 'auto';
                invitationEl.style.padding = isConnected ? ('10px 18px 10px ' + (ov + 14) + 'px') : '10px 16px';
            } else {
                invitationEl.style.right = (isConnected ? (activePreset.w - ov) : (activePreset.w + 10)) + 'px';
                invitationEl.style.left = 'auto';
                invitationEl.style.padding = isConnected ? ('10px ' + (ov + 14) + 'px 10px 18px') : '10px 16px';
            }
            var existingArrow = invitationEl.querySelector('[data-ygm-bubble-arrow="1"]');
            if (isConnected && existingArrow && existingArrow.parentNode) {
                existingArrow.parentNode.removeChild(existingArrow);
            } else if (!isConnected && !existingArrow && invitationEl.textContent) {
                setInvitationText(invitationEl, invitationEl.textContent);
            }
        }
    }

    function deduplicateContainers(primary) {
        var all = document.querySelectorAll('#ygm-chat-container');
        all.forEach(function (el) {
            if (el !== primary && el.parentNode) {
                el.parentNode.removeChild(el);
            }
        });
    }

    var SENSITIVE_PARAM_RE = /^(token|auth|password|passwd|secret|key|apikey|api_key|session|sid|jwt|code|email|phone|ssn|sin|cc|card|cvv|access_token|refresh_token)$/i;

    function sanitizeParentUrl(raw) {
        if (!raw) return '';
        try {
            var u = new URL(String(raw), window.location.href);
            if (u.protocol !== 'http:' && u.protocol !== 'https:') return '';
            var toDelete = [];
            u.searchParams.forEach(function (_val, k) {
                if (SENSITIVE_PARAM_RE.test(k)) toDelete.push(k);
            });
            toDelete.forEach(function (k) { u.searchParams.delete(k); });
            u.hash = '';
            return u.toString().slice(0, 600);
        } catch (_e) {
            return '';
        }
    }

    function cleanSnippet(raw, maxLen) {
        if (!raw) return '';
        return String(raw).replace(/\s+/g, ' ').trim().slice(0, maxLen);
    }

    function extractStructuredPageMeta() {
        var out = { price: '', summaryParts: [], breadcrumbs: [] };
        try {
            var scripts = document.querySelectorAll('script[type="application/ld+json"]');
            for (var i = 0; i < scripts.length && i < 8; i++) {
                var text = scripts[i].textContent;
                if (!text || text.length > 40000) continue;
                var parsed;
                try { parsed = JSON.parse(text); } catch (_jsonErr) { continue; }
                var nodes = [];
                if (Array.isArray(parsed)) nodes = parsed;
                else if (parsed && Array.isArray(parsed['@graph'])) nodes = parsed['@graph'];
                else if (parsed && typeof parsed === 'object') nodes = [parsed];
                for (var j = 0; j < nodes.length; j++) {
                    var node = nodes[j];
                    if (!node || typeof node !== 'object') continue;
                    var t = Array.isArray(node['@type']) ? node['@type'].join(' ') : String(node['@type'] || '');
                    if (/BreadcrumbList/i.test(t) && Array.isArray(node.itemListElement)) {
                        for (var b = 0; b < node.itemListElement.length && out.breadcrumbs.length < 6; b++) {
                            var item = node.itemListElement[b];
                            var label = cleanSnippet((item && (item.name || (item.item && item.item.name))) || '', 60);
                            if (label) out.breadcrumbs.push(label);
                        }
                    }
                    if (/Product|Vehicle|Car|MotorizedBicycle|Offer/i.test(t)) {
                        if (node.name) out.summaryParts.push(cleanSnippet(node.name, 120));
                        if (node.sku) out.summaryParts.push('SKU ' + cleanSnippet(node.sku, 40));
                        if (node.vehicleIdentificationNumber) out.summaryParts.push('VIN ' + cleanSnippet(node.vehicleIdentificationNumber, 40));
                        var offer = Array.isArray(node.offers) ? node.offers[0] : node.offers;
                        var rawPrice = (offer && offer.price) || node.price;
                        if (rawPrice && !out.price) {
                            var cur = (offer && offer.priceCurrency) || '';
                            out.price = cleanSnippet((cur ? cur + ' ' : '$') + String(rawPrice), 36);
                        }
                        if (node.description) out.summaryParts.push(cleanSnippet(node.description, 200));
                    }
                }
            }
        } catch (_ldErr) {}
        return out;
    }

    function collectParentPageContext() {
        var safeUrl = sanitizeParentUrl(window.location.href);
        var pathname = cleanSnippet(window.location.pathname || '', 260);
        var title = cleanSnippet(document.title || '', 220);
        var h1El = document.querySelector('h1');
        var h1 = cleanSnippet(h1El ? (h1El.innerText || h1El.textContent) : '', 220);
        var metaDescEl = document.querySelector('meta[name="description"], meta[property="og:description"]');
        var metaDescription = cleanSnippet(metaDescEl ? metaDescEl.getAttribute('content') : '', 320);
        var canonicalEl = document.querySelector('link[rel="canonical"]');
        var canonicalUrl = sanitizeParentUrl(canonicalEl ? canonicalEl.getAttribute('href') : '');

        var structured = extractStructuredPageMeta();
        var breadcrumbs = structured.breadcrumbs.slice(0, 6);
        if (breadcrumbs.length === 0) {
            try {
                var crumbEls = document.querySelectorAll('[aria-label*="breadcrumb" i] a, nav.breadcrumb a, .breadcrumbs a, .breadcrumb li');
                for (var c = 0; c < crumbEls.length && breadcrumbs.length < 6; c++) {
                    var crumbText = cleanSnippet(crumbEls[c].textContent || '', 60);
                    if (crumbText && breadcrumbs.indexOf(crumbText) === -1) breadcrumbs.push(crumbText);
                }
            } catch (_bcErr) {}
        }

        var detectedPrice = structured.price;
        if (!detectedPrice) {
            var priceMeta = document.querySelector('meta[property="product:price:amount"], meta[property="og:price:amount"]');
            if (priceMeta) detectedPrice = cleanSnippet(priceMeta.getAttribute('content'), 36);
        }

        var mainEl = document.querySelector('main, article, [role="main"], .entry-content, .vehicle-details, .unit-details');
        var mainSnippet = cleanSnippet(mainEl ? (mainEl.innerText || mainEl.textContent) : '', 600);
        var combinedForIds = [safeUrl, title, h1, metaDescription, mainSnippet].join(' ');

        var detectedStockNo = '';
        try {
            var qp = new URLSearchParams(window.location.search);
            detectedStockNo = cleanSnippet(qp.get('stockno') || qp.get('stock') || qp.get('stock_no') || '', 48);
        } catch (_qpErr) {}
        if (!detectedStockNo) {
            var stockMatch = combinedForIds.match(/(?:stock\s*(?:#|no\.?|number)?\s*[:#-]?\s*)([A-Z0-9][A-Z0-9-]{2,18})/i);
            if (stockMatch && stockMatch[1]) detectedStockNo = cleanSnippet(stockMatch[1], 48);
        }

        var detectedItemId = '';
        var idPathMatch = (safeUrl || '').match(/ID(\d{3,12})\.htm/i);
        if (idPathMatch && idPathMatch[1]) {
            detectedItemId = idPathMatch[1];
        } else {
            try {
                var qpId = new URLSearchParams(window.location.search).get('id');
                if (qpId) detectedItemId = cleanSnippet(qpId, 48);
            } catch (_idErr) {}
        }

        var pageSummary = cleanSnippet(
            structured.summaryParts.length > 0 ? structured.summaryParts.join(' | ') : mainSnippet,
            380
        );

        return {
            url: safeUrl || undefined,
            pathname: pathname || undefined,
            title: title || undefined,
            h1: h1 || undefined,
            metaDescription: metaDescription || undefined,
            canonicalUrl: canonicalUrl || undefined,
            breadcrumbs: breadcrumbs.length > 0 ? breadcrumbs : undefined,
            detectedStockNo: detectedStockNo || undefined,
            detectedItemId: detectedItemId || undefined,
            detectedPrice: detectedPrice || undefined,
            pageSummary: pageSummary || undefined,
            updatedAt: new Date().toISOString()
        };
    }

    function buildIframeSrcWithPageContext(rawAppUrl) {
        try {
            var u = new URL(rawAppUrl, window.location.href);
            var ctx = collectParentPageContext();
            if (ctx.url) u.searchParams.set('parentUrl', ctx.url.slice(0, 400));
            if (ctx.title) u.searchParams.set('parentTitle', ctx.title.slice(0, 160));
            if (ctx.h1) u.searchParams.set('parentH1', ctx.h1.slice(0, 160));
            return u.toString();
        } catch (_urlErr) {
            return rawAppUrl;
        }
    }

    function mountWidget() {
        var container = document.getElementById('ygm-chat-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'ygm-chat-container';
            Object.assign(container.style, {
                position: 'fixed',
                bottom: '20px',
                right: '20px',
                width: '80px',
                height: '80px',
                zIndex: '999999',
                transition: 'width 0.3s ease, height 0.3s ease, border-radius 0.3s ease',
                borderRadius: '50%',
                overflow: 'visible',
                display: 'flex',
                flexDirection: 'column',
                pointerEvents: 'auto',
                boxShadow: '0 4px 15px rgba(0,0,0,0.1)'
            });
            applyPlacementStyles(container);
            document.body.appendChild(container);
        }

        var invitation = container.querySelector('#ygm-chat-invitation') || document.getElementById('ygm-chat-invitation');
        if (!invitation) {
            invitation = document.createElement('div');
            invitation.id = 'ygm-chat-invitation';
            setInvitationText(invitation, INVITATION_TEXT);
            Object.assign(invitation.style, {
                position: 'absolute',
                right: '90px',
                top: '50%',
                transform: 'translateY(-50%)',
                backgroundColor: BUBBLE_BG,
                color: 'white',
                padding: '10px 16px',
                borderRadius: '12px',
                fontSize: '14px',
                fontWeight: '600',
                whiteSpace: 'nowrap',
                boxShadow: '0 4px 15px rgba(0,0,0,0.2)',
                border: '1px solid rgba(212, 175, 55, 0.3)',
                opacity: '0',
                visibility: 'hidden',
                transition: 'opacity 0.3s ease, visibility 0.3s ease',
                zIndex: '1000001',
                pointerEvents: 'auto',
                cursor: 'pointer'
            });
            invitation.addEventListener('click', function () {
                if (iframe && iframe.contentWindow) {
                    try {
                        iframe.contentWindow.postMessage({
                            type: 'YGM_INVITATION_BUBBLE_CLICK',
                            label: String(invitation.textContent || INVITATION_TEXT).trim().slice(0, 160),
                            staticOverlay: Boolean(invitation.dataset && invitation.dataset.ygmStaticOverlay === '1')
                        }, targetIframeOrigin);
                    } catch (_invClickErr) {}
                }
            });
            container.appendChild(invitation);
        }

        var iframe = container.querySelector('iframe');
        if (!iframe) {
            iframe = document.createElement('iframe');
            iframe.src = ENABLE_PAGE_CONTEXT ? buildIframeSrcWithPageContext(APP_URL) : APP_URL;
            if (/Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini|Mobile|mobile/i.test(navigator.userAgent || '')) {
                iframe.setAttribute('allow', 'microphone');
            }
            iframe.setAttribute('title', 'Chat with ' + BOT_NAME);
            Object.assign(iframe.style, {
                width: '100%',
                height: '100%',
                border: 'none',
                background: 'transparent',
                borderRadius: openRadiusPx + 'px'
            });
            container.appendChild(iframe);
        }
        if (iframe && iframe.hasAttribute('sandbox')) {
            var sbTokens = (iframe.getAttribute('sandbox') || '').split(/\s+/).filter(Boolean);
            if (sbTokens.indexOf('allow-top-navigation-by-user-activation') === -1 && sbTokens.indexOf('allow-top-navigation') === -1) {
                sbTokens.push('allow-top-navigation-by-user-activation');
            }
            if (sbTokens.indexOf('allow-popups') === -1) sbTokens.push('allow-popups');
            if (sbTokens.indexOf('allow-popups-to-escape-sandbox') === -1) sbTokens.push('allow-popups-to-escape-sandbox');
            iframe.setAttribute('sandbox', sbTokens.join(' '));
        }

        deduplicateContainers(container);

        var targetIframeOrigin = '*';
        try {
            targetIframeOrigin = new URL(APP_URL, window.location.href).origin || '*';
        } catch (_origErr) {}

        var lastPageSignature = '';
        function pushPageContextToIframe(force) {
            if (!ENABLE_PAGE_CONTEXT) return;
            if (!iframe || !iframe.contentWindow) return;
            try {
                var ctx = collectParentPageContext();
                var sig = [ctx.url || '', ctx.title || '', ctx.h1 || '', ctx.detectedStockNo || ''].join('|');
                if (!force && sig === lastPageSignature) return;
                lastPageSignature = sig;
                iframe.contentWindow.postMessage({
                    type: 'YGM_PAGE_CONTEXT',
                    pageContext: ctx
                }, targetIframeOrigin);
            } catch (_postErr) {}
        }

        var isChatOpen = false;
        var isWidgetReady = false;
        var pendingWidgetCommand = null;

        function normalizeStarterArgs(arg, opts) {
            var rawMsg = '';
            var autoSend = false;
            if (typeof arg === 'string') {
                rawMsg = arg;
                autoSend = Boolean(opts && (opts.autoSend || opts.send));
            } else if (arg && typeof arg === 'object') {
                rawMsg = typeof arg.message === 'string' ? arg.message : (typeof arg.prompt === 'string' ? arg.prompt : '');
                autoSend = Boolean(arg.autoSend || arg.send || (opts && (opts.autoSend || opts.send)));
            } else if (opts && typeof opts === 'object') {
                autoSend = Boolean(opts.autoSend || opts.send);
            }
            var cleanMsg = String(rawMsg || '').replace(/[\u0000-\u001F\u007F]+/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 500);
            return { message: cleanMsg || undefined, autoSend: Boolean(cleanMsg && autoSend) };
        }

        function flushPendingWidgetCommand() {
            if (!pendingWidgetCommand || !iframe || !iframe.contentWindow) return;
            var nextCmd = pendingWidgetCommand;
            pendingWidgetCommand = null;
            try {
                iframe.contentWindow.postMessage(nextCmd, targetIframeOrigin);
            } catch (_flushErr) {}
        }

        function dispatchWidgetCommand(action, arg, opts) {
            var norm = (action === 'open' || action === 'toggle')
                ? normalizeStarterArgs(arg, opts)
                : { message: undefined, autoSend: false };
            var payload = {
                type: 'YGM_WIDGET_COMMAND',
                action: action,
                message: norm.message,
                autoSend: norm.autoSend
            };
            if (!isWidgetReady || !iframe || !iframe.contentWindow) {
                pendingWidgetCommand = payload;
                return;
            }
            try {
                iframe.contentWindow.postMessage(payload, targetIframeOrigin);
            } catch (_cmdErr) {}
        }

        var hostTriggerApi = {
            open: function (arg, opts) { dispatchWidgetCommand('open', arg, opts); },
            close: function () { dispatchWidgetCommand('close'); },
            toggle: function (arg, opts) { dispatchWidgetCommand('toggle', arg, opts); },
            isOpen: function () { return Boolean(isChatOpen); }
        };
        window.YouGoChat = hostTriggerApi;
        window.ygmOpenChat = hostTriggerApi.open;
        window.ygmCloseChat = hostTriggerApi.close;
        window.ygmToggleChat = hostTriggerApi.toggle;

        if (!window.__YGM_CHAT_TRIGGER_DELEGATE_BOUND__) {
            window.__YGM_CHAT_TRIGGER_DELEGATE_BOUND__ = true;
            document.addEventListener('click', function (ev) {
                var target = ev.target && ev.target.closest
                    ? ev.target.closest('[data-ygm-open-chat], [data-ygm-chat-action], .ygm-open-chat, .ygm-close-chat, .ygm-toggle-chat')
                    : null;
                if (!target) return;
                var tag = (target.tagName || '').toUpperCase();
                var href = tag === 'A' ? String(target.getAttribute('href') || '').trim() : '';
                if ((tag === 'A' && (!href || href === '#' || /^javascript:/i.test(href))) || target.getAttribute('data-ygm-prevent-default') === 'true') {
                    ev.preventDefault();
                }
                var rawAction = String(target.getAttribute('data-ygm-chat-action') || '').trim().toLowerCase();
                var action = (rawAction === 'open' || rawAction === 'close' || rawAction === 'toggle')
                    ? rawAction
                    : (target.classList.contains('ygm-close-chat')
                        ? 'close'
                        : (target.classList.contains('ygm-toggle-chat') ? 'toggle' : 'open'));
                var explicitMsg = target.getAttribute('data-ygm-chat-message');
                var attrOpenVal = target.getAttribute('data-ygm-open-chat');
                var starterMsg = (explicitMsg && explicitMsg.trim())
                    ? explicitMsg
                    : (attrOpenVal && !/^(true|1|open|yes)$/i.test(attrOpenVal.trim()) ? attrOpenVal : '');
                var autoSend = /^(true|1|yes)$/i.test(String(target.getAttribute('data-ygm-chat-autosend') || '').trim());
                var api = window.YouGoChat;
                if (!api) return;
                if (action === 'close') {
                    api.close();
                } else if (action === 'toggle') {
                    api.toggle(starterMsg || undefined, { autoSend: autoSend });
                } else {
                    api.open(starterMsg || undefined, { autoSend: autoSend });
                }
            });
        }

        iframe.addEventListener('load', function () {
            if (ENABLE_PAGE_CONTEXT) {
                pushPageContextToIframe(true);
            }
            setTimeout(function () {
                if (!isWidgetReady) {
                    isWidgetReady = true;
                    flushPendingWidgetCommand();
                }
            }, 350);
        });

        if (ENABLE_PAGE_CONTEXT) {
            window.addEventListener('popstate', function () { pushPageContextToIframe(true); });
            window.addEventListener('hashchange', function () { pushPageContextToIframe(true); });
            try {
                var origPushState = window.history.pushState;
                var origReplaceState = window.history.replaceState;
                if (typeof origPushState === 'function') {
                    window.history.pushState = function () {
                        var res = origPushState.apply(this, arguments);
                        setTimeout(function () { pushPageContextToIframe(true); }, 150);
                        return res;
                    };
                }
                if (typeof origReplaceState === 'function') {
                    window.history.replaceState = function () {
                        var res = origReplaceState.apply(this, arguments);
                        setTimeout(function () { pushPageContextToIframe(true); }, 150);
                        return res;
                    };
                }
            } catch (_histErr) {}
            setInterval(function () { pushPageContextToIframe(false); }, 2000);
        }

        function isTrustedYgmOrigin(originRaw) {
            if (!originRaw) return false;
            try {
                var parsedOrigin = new URL(originRaw);
                var parsedApp = new URL(APP_URL);
                if (parsedOrigin.origin === parsedApp.origin) return true;
                var host = parsedOrigin.hostname.toLowerCase();
                return parsedOrigin.protocol === 'https:' && (host === 'yougomedia.com' || host.slice(-15) === '.yougomedia.com');
            } catch (_err) {
                return false;
            }
        }

        window.addEventListener('message', function (event) {
            if (iframe && event.source !== iframe.contentWindow) return;
            if (!isTrustedYgmOrigin(event.origin)) {
                return;
            }

            var data = event.data;
            if (!data || typeof data !== 'object') return;

            deduplicateContainers(container);

            if (data.type === 'YGM_WIDGET_READY') {
                isWidgetReady = true;
                flushPendingWidgetCommand();
                return;
            }

            if (data.type === 'YGM_REQUEST_PAGE_CONTEXT') {
                if (ENABLE_PAGE_CONTEXT) {
                    pushPageContextToIframe(true);
                }
                return;
            }

            if (ENABLE_FRONTEND_ANALYTICS && data.type === 'YGM_CHATBOT_ANALYTICS_EVENT' && data.eventName) {
                window.dataLayer = window.dataLayer || [];
                window.dataLayer.push(Object.assign({ event: data.eventName }, data.payload || {}));
                if (typeof window.gtag === 'function') {
                    window.gtag('event', data.eventName, data.payload || {});
                }
            }

            if (data.type === 'CHAT_STATE_CHANGE') {
                isWidgetReady = true;
                isChatOpen = Boolean(data.isOpen);
                flushPendingWidgetCommand();
                if (typeof data.desktopWidth === 'number') {
                    desktopWidth = Math.min(760, Math.max(340, Math.round(data.desktopWidth)));
                }
                if (typeof data.desktopHeight === 'number') {
                    desktopHeight = Math.min(920, Math.max(520, Math.round(data.desktopHeight)));
                }
                if (typeof data.allowDesktopResize === 'boolean') {
                    allowDesktopResize = data.allowDesktopResize;
                }
                if (data.widgetPosition && ['bottom-right', 'bottom-left', 'top-right', 'top-left'].includes(data.widgetPosition)) {
                    widgetPosition = data.widgetPosition;
                }
                if (typeof data.widgetOffsetX === 'number') {
                    offsetX = Math.max(0, Math.min(300, Math.round(data.widgetOffsetX)));
                }
                if (typeof data.widgetOffsetY === 'number') {
                    offsetY = Math.max(0, Math.min(300, Math.round(data.widgetOffsetY)));
                }
                if (typeof data.openRadiusPx === 'number' && isFinite(data.openRadiusPx)) {
                    openRadiusPx = Math.max(0, Math.min(32, Math.round(data.openRadiusPx)));
                }
                applyPlacementStyles(container);

                if (data.isOpen) {
                    var isMobile = window.innerWidth <= 640;
                    container.style.width = isMobile ? 'calc(100vw - 16px)' : (desktopWidth + 'px');
                    container.style.height = isMobile ? 'calc(100dvh - 16px)' : (desktopHeight + 'px');
                    container.style.maxWidth = 'calc(100vw - 16px)';
                    container.style.maxHeight = 'calc(100dvh - 16px)';
                    container.style.borderRadius = isMobile ? '0px' : (openRadiusPx + 'px');
                    if (iframe) {
                        iframe.style.borderRadius = isMobile ? '0px' : (openRadiusPx + 'px');
                    }
                    container.style.border = 'none';
                    container.style.boxShadow = '0 20px 50px rgba(0,0,0,0.25)';
                    container.style.overflow = 'hidden';

                    invitation.style.opacity = '0';
                    invitation.style.visibility = 'hidden';
                    pushPageContextToIframe(true);
                } else {
                    applyLauncherPresetToClosedFrame(container, invitation, iframe);
                    if (invitation.dataset && invitation.dataset.ygmStaticOverlay === '1') {
                        invitation.style.opacity = '1';
                        invitation.style.visibility = 'visible';
                    }
                }
            }

            if (data.type === 'CHAT_RESIZE_DIMENSIONS' && allowDesktopResize && window.innerWidth > 640) {
                var rawW = typeof data.desktopWidth === 'number' ? data.desktopWidth : data.width;
                var rawH = typeof data.desktopHeight === 'number' ? data.desktopHeight : data.height;
                if (data.isResizing) {
                    container.style.transition = 'none';
                }
                if (typeof rawW === 'number' && isFinite(rawW)) {
                    desktopWidth = Math.min(820, Math.max(320, Math.round(rawW)));
                    container.style.width = desktopWidth + 'px';
                }
                if (typeof rawH === 'number' && isFinite(rawH)) {
                    desktopHeight = Math.min(920, Math.max(460, Math.round(rawH)));
                    container.style.height = desktopHeight + 'px';
                }
            }

            if (data.type === 'RESIZE_END') {
                if (typeof container.__ygmStopResize === 'function') {
                    container.__ygmStopResize();
                } else {
                    container.style.transition = 'width 0.3s ease, height 0.3s ease, border-radius 0.3s ease';
                    if (iframe) iframe.style.pointerEvents = 'auto';
                }
            }

            if (data.type === 'RESIZE_START' && allowDesktopResize && window.innerWidth > 640) {
                if (typeof container.__ygmStopResize === 'function') {
                    container.__ygmStopResize();
                }
                var dir = data.direction === 'bottom-right' ? 'bottom-right' : 'top-left';
                var startWidth = container.offsetWidth || desktopWidth;
                var startHeight = container.offsetHeight || desktopHeight;
                var hasScreenStart = typeof data.screenX === 'number' && typeof data.screenY === 'number' && (data.screenX !== 0 || data.screenY !== 0);
                var startX = hasScreenStart ? data.screenX : null;
                var startY = hasScreenStart ? data.screenY : null;
                container.style.transition = 'none';
                iframe.style.pointerEvents = 'none';

                var shield = document.createElement('div');
                shield.setAttribute('data-ygm-resize-shield', '1');
                shield.style.cssText = 'position:fixed;inset:0;z-index:2147483647;cursor:nwse-resize;background:transparent;user-select:none;touch-action:none;';
                document.body.appendChild(shield);

                try {
                    if (iframe && iframe.contentWindow) {
                        iframe.contentWindow.postMessage({ type: 'YGM_PARENT_RESIZE_ACTIVE' }, targetIframeOrigin);
                    }
                } catch (_ackErr) {}

                var resizeStopped = false;
                function onParentMouseMove(ev) {
                    if (resizeStopped) return;
                    if (typeof ev.buttons === 'number' && (ev.buttons & 1) === 0) {
                        onParentMouseUp();
                        return;
                    }
                    var curX = hasScreenStart ? ev.screenX : ev.clientX;
                    var curY = hasScreenStart ? ev.screenY : ev.clientY;
                    if (startX === null || startY === null) {
                        startX = curX;
                        startY = curY;
                    }
                    var deltaX = curX - startX;
                    var deltaY = curY - startY;
                    var maxW = Math.min(820, window.innerWidth - 16);
                    var maxH = Math.min(920, window.innerHeight - 16);
                    desktopWidth = Math.min(maxW, Math.max(320, Math.round(dir === 'top-left' ? startWidth - deltaX : startWidth + deltaX)));
                    desktopHeight = Math.min(maxH, Math.max(460, Math.round(dir === 'top-left' ? startHeight - deltaY : startHeight + deltaY)));
                    container.style.width = desktopWidth + 'px';
                    container.style.height = desktopHeight + 'px';
                }

                function onParentMouseUp() {
                    if (resizeStopped) return;
                    resizeStopped = true;
                    container.__ygmStopResize = null;
                    container.style.transition = 'width 0.3s ease, height 0.3s ease, border-radius 0.3s ease';
                    iframe.style.pointerEvents = 'auto';
                    if (shield && shield.parentNode) {
                        shield.parentNode.removeChild(shield);
                    }
                    window.removeEventListener('pointermove', onParentMouseMove, true);
                    window.removeEventListener('pointerup', onParentMouseUp, true);
                    window.removeEventListener('pointercancel', onParentMouseUp, true);
                    window.removeEventListener('mousemove', onParentMouseMove, true);
                    window.removeEventListener('mouseup', onParentMouseUp, true);
                    window.removeEventListener('blur', onParentMouseUp);
                    document.removeEventListener('visibilitychange', onParentVis);
                    window.removeEventListener('keydown', onParentKey);
                    try {
                        if (iframe && iframe.contentWindow) {
                            iframe.contentWindow.postMessage({
                                type: 'YGM_RESIZE_END',
                                desktopWidth: desktopWidth,
                                desktopHeight: desktopHeight,
                                width: desktopWidth,
                                height: desktopHeight
                            }, targetIframeOrigin);
                        }
                    } catch (_endErr) {}
                }

                function onParentVis() {
                    if (document.hidden) onParentMouseUp();
                }

                function onParentKey(ev) {
                    if (ev.key === 'Escape') onParentMouseUp();
                }

                container.__ygmStopResize = onParentMouseUp;
                window.addEventListener('pointermove', onParentMouseMove, true);
                window.addEventListener('pointerup', onParentMouseUp, true);
                window.addEventListener('pointercancel', onParentMouseUp, true);
                window.addEventListener('mousemove', onParentMouseMove, true);
                window.addEventListener('mouseup', onParentMouseUp, true);
                window.addEventListener('blur', onParentMouseUp);
                document.addEventListener('visibilitychange', onParentVis);
                window.addEventListener('keydown', onParentKey);
            }

            if (!HAS_MANUAL_OVERRIDE && data.invitationText && typeof data.invitationText === 'string') {
                setInvitationText(invitation, data.invitationText);
            }

            if (data.type === 'YGM_NAVIGATE_PARENT' && typeof data.url === 'string') {
                try {
                    var targetUrl = new URL(data.url, window.location.href);
                    if (targetUrl.protocol === 'http:' || targetUrl.protocol === 'https:') {
                        var hostNow = (window.location.hostname || '').toLowerCase().replace(/^www\./, '');
                        var hostNext = (targetUrl.hostname || '').toLowerCase().replace(/^www\./, '');
                        var isSameDomain =
                            hostNext === hostNow ||
                            (hostNow && hostNext.slice(-(hostNow.length + 1)) === '.' + hostNow) ||
                            (hostNext && hostNow.slice(-(hostNext.length + 1)) === '.' + hostNext);
                        if (isSameDomain) {
                            window.location.assign(targetUrl.toString());
                        }
                    }
                } catch (_navErr) {}
            }

            if (data.type === 'CHAT_LAUNCHER_STYLE_SYNC') {
                var nextKey = typeof data.launcherStyleKey === 'string' ? data.launcherStyleKey.trim() : '';
                if (nextKey && Object.prototype.hasOwnProperty.call(LAUNCHER_PRESETS, nextKey)) {
                    activeLauncherStyleKey = nextKey;
                    activePreset = LAUNCHER_PRESETS[nextKey];
                    if (data.abVariantRole === 'champion' || data.abVariantRole === 'challenger') {
                        container.setAttribute('data-ab-variant-role', data.abVariantRole);
                    }
                    if (!isChatOpen) {
                        applyLauncherPresetToClosedFrame(container, invitation, iframe);
                    }
                }
            }

            if (data.type === 'CHAT_INVITATION_SYNC') {
                if (invitation.dataset) {
                    invitation.dataset.ygmStaticOverlay = data.staticOverlay ? '1' : '0';
                }
                if (!isChatOpen) {
                    invitation.style.opacity = data.staticOverlay ? '1' : '0';
                    invitation.style.visibility = data.staticOverlay ? 'visible' : 'hidden';
                }
            }

            if (data.type === 'CHAT_HOVER_CHANGE') {
                if (typeof data.staticOverlay === 'boolean' && invitation.dataset) {
                    invitation.dataset.ygmStaticOverlay = data.staticOverlay ? '1' : '0';
                }
                if (!isChatOpen) {
                    var keepVisible = Boolean(
                        data.isHovered || (invitation.dataset && invitation.dataset.ygmStaticOverlay === '1')
                    );
                    invitation.style.opacity = keepVisible ? '1' : '0';
                    invitation.style.visibility = keepVisible ? 'visible' : 'hidden';
                }
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mountWidget);
    } else {
        mountWidget();
    }
})();
