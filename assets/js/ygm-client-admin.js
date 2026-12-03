(function () {
    var cfg = window.YGM_CLIENT_ADMIN_CFG || {};

    if (cfg.emailStudioSample) {
        var sample = cfg.emailStudioSample;
        window.__ygmClActiveTpl = 'staff_lead_notification';

        function interp(s) {
            return String(s || '').replace(/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/g, function (_, k) {
                return Object.prototype.hasOwnProperty.call(sample, k) ? sample[k] : ('{{' + k + '}}');
            });
        }

        window.ygmSelectClientEsTpl = function (tid) {
            window.__ygmClActiveTpl = tid;
            var n = document.getElementById('ygm-cl-es-name');
            if (n) n.textContent = tid;
            window.ygmRefreshClientEsPreview();
        };

        function findTemplateField(className, templateId) {
            var nodes = document.getElementsByClassName(className);
            for (var i = 0; i < nodes.length; i++) {
                if (nodes[i].getAttribute('data-tpl') === templateId) {
                    return nodes[i];
                }
            }
            return null;
        }

        function isSafeHttpLogoUrl(rawUrl) {
            var trimmed = String(rawUrl || '').trim();
            if (!trimmed || !/^https?:\/\//i.test(trimmed)) return false;
            try {
                var parsed = new URL(trimmed);
                return parsed.protocol === 'https:' || parsed.protocol === 'http:';
            } catch (e) {
                return false;
            }
        }

        window.ygmRefreshClientEsPreview = function () {
            var tid = String(window.__ygmClActiveTpl || 'staff_lead_notification');
            var sEl = findTemplateField('ygm-cl-es-subj', tid);
            var bEl = findTemplateField('ygm-cl-es-body', tid);
            var prevSubj = document.getElementById('ygm-cl-prev-subj');
            var prevBody = document.getElementById('ygm-cl-prev-body');
            if (sEl && prevSubj) prevSubj.textContent = interp(sEl.value);
            if (bEl && prevBody) prevBody.textContent = interp(bEl.value);

            var snd = document.getElementById('ygm-cl-es-sender');
            var prevFrom = document.getElementById('ygm-cl-prev-from');
            if (snd && prevFrom) prevFrom.textContent = snd.value;

            var hdr = document.getElementById('ygm-cl-es-hdr');
            var prevHdr = document.getElementById('ygm-cl-prev-hdr');
            if (hdr && hdr.value && prevHdr) prevHdr.style.background = hdr.value;

            var acc = document.getElementById('ygm-cl-es-acc');
            var prevBtn = document.getElementById('ygm-cl-prev-btn');
            if (acc && acc.value && prevBtn) prevBtn.style.background = acc.value;

            var sub = document.getElementById('ygm-cl-es-sub');
            var prevSub = document.getElementById('ygm-cl-prev-sub');
            if (sub && prevSub) prevSub.textContent = sub.value;

            var ftr = document.getElementById('ygm-cl-es-ftr');
            var prevFtr = document.getElementById('ygm-cl-prev-ftr');
            if (ftr && prevFtr) prevFtr.textContent = ftr.value;

            var lg = document.getElementById('ygm-cl-es-logo');
            var lgImg = document.getElementById('ygm-cl-prev-logo');
            if (lg && lgImg) {
                var logoCandidate = String(lg.value || '').trim();
                if (isSafeHttpLogoUrl(logoCandidate)) {
                    lgImg.src = logoCandidate;
                    lgImg.style.display = 'block';
                } else {
                    lgImg.removeAttribute('src');
                    lgImg.style.display = 'none';
                }
            }
        };

        window.ygmInsertClientMergeTag = function (tag) {
            var f = window.__ygmClEsField;
            if (!f) return;
            var st = f.selectionStart || f.value.length;
            var en = f.selectionEnd || f.value.length;
            f.value = f.value.slice(0, st) + tag + f.value.slice(en);
            f.focus();
            window.ygmRefreshClientEsPreview();
        };

        setTimeout(window.ygmRefreshClientEsPreview, 80);
    }
})();
