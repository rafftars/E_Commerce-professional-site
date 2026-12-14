/* ============================================================
   CLEAN&FAIRCOS - SWEETALERT.JS  (pink & white theme)
   ============================================================
   Custom SweetAlert + Equalizer loader - Clean&FairCos color
   scheme (white & pink) me. Koi CDN/library ki zaroorat nahi.

   API:
     NuraSwal.success(title, text)            Promise
     NuraSwal.error(title, text)              Promise
     NuraSwal.warning(title, text)            Promise
     NuraSwal.info(title, text)               Promise
     NuraSwal.fire({icon,title,text,...})     Promise
     NuraSwal.confirm({title,text,...})       Promise<boolean>
     NuraSwal.toast(msg, icon)                void
     NuraEq.show(text)  /  NuraEq.hide()      void

   AUTO-BINDING (har action par automatic):
     1) PHP flash messages  -> pink sweet alert (bootstrap alert ko
        convert kar deta hai)
     2) [data-confirm]      -> pink confirm dialog (delete/block/reject...)
     3) har <form> submit   -> equalizer loading overlay
     4) har internal link   -> equalizer loading overlay
     5) REAL page-load      -> equalizer tab tak chalta hai jab tak
        poora page + images actually load nahi ho jate (window.load)
     6) LOGIN BOOT          -> login ke baad 3 second ka boot screen:
        equalizer + progress bar (0-100%) + status texts
        (Downloading pages... Waiting for setup...)
        <body data-boot="customer|admin" data-boot-name="..."> se activate
   ============================================================ */
(function () {
    'use strict';

    /* =========================================================
       EQUALIZER LOADER
       ========================================================= */
    var eqEl = null;
    var eqShownAt = 0;

    function eqBuild() {
        eqEl = document.createElement('div');
        eqEl.className = 'eq-overlay';
        eqEl.innerHTML =
            '<div class="eq-card">' +
                '<div class="eq-bars">' +
                    '<span></span><span></span><span></span><span></span>' +
                    '<span></span><span></span><span></span>' +
                '</div>' +
                '<div class="eq-brand">Clean&FairCos <span class="eq-dot">.</span></div>' +
                '<div class="eq-text"><span class="eq-msg">Loading</span><span class="eq-dots"></span></div>' +
            '</div>';
        document.body.appendChild(eqEl);
        /* next frame me show karo taake CSS transition chale */
        requestAnimationFrame(function () {
            requestAnimationFrame(function () { eqEl.classList.add('eq-show'); });
        });
    }

    var NuraEq = {
        show: function (text) {
            if (!eqEl) eqBuild();
            else {
                eqEl.classList.remove('eq-hide');
                eqEl.classList.add('eq-show');
            }
            eqShownAt = Date.now();
            var m = eqEl.querySelector('.eq-msg');
            if (m && text) m.textContent = text;
        },
        hide: function () {
            if (!eqEl) return;
            /* overlay kam az kam 450ms visible rahe - bohat fast load
               par sirf jhalke nahi, smooth fade-out ho */
            var wait = Math.max(0, 450 - (Date.now() - eqShownAt));
            setTimeout(function () {
                if (eqEl) eqEl.classList.remove('eq-show');
            }, wait);
        }
    };
    window.NuraEq = NuraEq;

    /* =========================================================
       ICONS (inline SVG - pink stroke, animated draw)
       ========================================================= */
    function iconSvg(type) {
        switch (type) {
            case 'success':
                return '<svg width="46" height="46" viewBox="0 0 52 52">' +
                    '<circle cx="26" cy="26" r="24" fill="none" stroke="currentColor" stroke-width="3" opacity="0.3"/>' +
                    '<path class="nswal-draw" fill="none" stroke="currentColor" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round" d="M14 27 L23 36 L38 17"/></svg>';
            case 'error':
                return '<svg width="46" height="46" viewBox="0 0 52 52">' +
                    '<circle cx="26" cy="26" r="24" fill="none" stroke="currentColor" stroke-width="3" opacity="0.3"/>' +
                    '<path class="nswal-draw" fill="none" stroke="currentColor" stroke-width="4.5" stroke-linecap="round" d="M17 17 L35 35"/>' +
                    '<path class="nswal-draw" fill="none" stroke="currentColor" stroke-width="4.5" stroke-linecap="round" d="M35 17 L17 35"/></svg>';
            case 'warning':
                return '<svg width="46" height="46" viewBox="0 0 52 52">' +
                    '<path fill="currentColor" opacity="0.12" d="M26 4 L50 46 L2 46 Z"/>' +
                    '<line x1="26" y1="19" x2="26" y2="32" stroke="currentColor" stroke-width="4.5" stroke-linecap="round"/>' +
                    '<circle cx="26" cy="39" r="2.6" fill="currentColor"/></svg>';
            case 'question':
                return '<svg width="46" height="46" viewBox="0 0 52 52">' +
                    '<circle cx="26" cy="26" r="24" fill="none" stroke="currentColor" stroke-width="3" opacity="0.3"/>' +
                    '<path fill="none" stroke="currentColor" stroke-width="4.5" stroke-linecap="round" d="M20 20 a6 6 0 1 1 8 5.7 c-1.6 0.7 -2 1.9 -2 3.8"/>' +
                    '<circle cx="26" cy="37" r="2.6" fill="currentColor"/></svg>';
            default: /* info */
                return '<svg width="46" height="46" viewBox="0 0 52 52">' +
                    '<circle cx="26" cy="26" r="24" fill="none" stroke="currentColor" stroke-width="3" opacity="0.3"/>' +
                    '<line x1="26" y1="23" x2="26" y2="36" stroke="currentColor" stroke-width="4.5" stroke-linecap="round"/>' +
                    '<circle cx="26" cy="16" r="2.6" fill="currentColor"/></svg>';
        }
    }

    /* =========================================================
       SWEET ALERT CORE
       ========================================================= */
    var swalCount = 0;

    function fire(opts) {
        opts = opts || {};
        return new Promise(function (resolve) {
            var id = ++swalCount;

            var overlay = document.createElement('div');
            overlay.className = 'nswal-overlay';
            overlay.setAttribute('data-nswal-id', id);
            overlay.innerHTML =
                '<div class="nswal-modal" role="dialog" aria-modal="true">' +
                    '<button type="button" class="nswal-close" aria-label="Close">&times;</button>' +
                    '<div class="nswal-icon nswal-icon-' + (opts.icon || 'info') + '">' + iconSvg(opts.icon || 'info') + '</div>' +
                    '<h2 class="nswal-title"></h2>' +
                    '<p class="nswal-text"></p>' +
                    '<div class="nswal-actions">' +
                        (opts.showCancel ? '<button type="button" class="nswal-btn nswal-btn-cancel"></button>' : '') +
                        '<button type="button" class="nswal-btn nswal-btn-confirm"></button>' +
                    '</div>' +
                '</div>';

            var modal   = overlay.querySelector('.nswal-modal');
            var titleEl = overlay.querySelector('.nswal-title');
            var textEl  = overlay.querySelector('.nswal-text');
            var okBtn   = overlay.querySelector('.nswal-btn-confirm');
            var noBtn   = overlay.querySelector('.nswal-btn-cancel');

            titleEl.textContent = opts.title || '';
            textEl.textContent  = opts.text || '';
            textEl.style.display = opts.text ? '' : 'none';
            okBtn.textContent   = opts.confirmText || 'OK';
            if (noBtn) noBtn.textContent = opts.cancelText || 'Cancel';
            if (opts.danger) okBtn.classList.add('nswal-btn-danger');

            function close(result) {
                overlay.classList.remove('nswal-open');
                document.body.classList.remove('nswal-lock');
                setTimeout(function () { overlay.remove(); }, 180);
                resolve(result);
            }

            okBtn.addEventListener('click', function () { close(true); });
            if (noBtn) noBtn.addEventListener('click', function () { close(false); });
            overlay.querySelector('.nswal-close').addEventListener('click', function () { close(false); });
            overlay.addEventListener('click', function (e) {
                if (e.target === overlay) close(false);
            });
            document.addEventListener('keydown', function escListener(e) {
                if (e.key === 'Escape' && document.body.contains(overlay)) {
                    document.removeEventListener('keydown', escListener);
                    close(false);
                }
            });

            document.body.appendChild(overlay);
            document.body.classList.add('nswal-lock');
            requestAnimationFrame(function () {
                requestAnimationFrame(function () { overlay.classList.add('nswal-open'); });
            });

            /* focus confirm button (keyboard friendly) */
            setTimeout(function () { okBtn.focus(); }, 220);

            /* auto close timer (success/info toasts) */
            if (opts.timer && opts.timer > 0) {
                setTimeout(function () {
                    if (document.body.contains(overlay)) close(true);
                }, opts.timer);
            }
        });
    }

    function quick(icon, timer) {
        return function (title, text, extra) {
            var o = extra || {};
            o.icon = icon;
            o.title = title;
            o.text = text;
            if (!o.timer && timer) o.timer = timer;
            return fire(o);
        };
    }

    var NuraSwal = {
        fire: fire,
        success: quick('success', 3000),
        error: quick('error', 0),
        warning: quick('warning', 0),
        info: quick('info', 3000),
        confirm: function (opts) {
            opts = opts || {};
            opts.showCancel = true;
            opts.confirmText = opts.confirmText || 'Yes, do it';
            opts.cancelText = opts.cancelText || 'Cancel';
            return fire(opts).then(function (ok) { return !!ok; });
        },
        toast: function (msg, icon) {
            var wrap = document.querySelector('.nswal-toast-wrap');
            if (!wrap) {
                wrap = document.createElement('div');
                wrap.className = 'nswal-toast-wrap';
                document.body.appendChild(wrap);
            }
            var t = document.createElement('div');
            t.className = 'nswal-toast' + (icon === 'error' ? ' nswal-toast-error' : icon === 'info' ? ' nswal-toast-info' : '');
            var iconName = icon === 'error' ? 'x-circle-fill' : icon === 'info' ? 'info-circle-fill' : 'check-circle-fill';
            t.innerHTML = '<i class="bi bi-' + iconName + '"></i><span></span>';
            t.querySelector('span').textContent = msg;
            wrap.appendChild(t);
            requestAnimationFrame(function () { t.classList.add('nswal-toast-in'); });
            setTimeout(function () {
                t.classList.remove('nswal-toast-in');
                setTimeout(function () { t.remove(); }, 300);
            }, 3000);
        }
    };
    window.NuraSwal = NuraSwal;

    /* =========================================================
       AUTO-BINDING (DOMContentLoaded ke baad)
       ========================================================= */

    /* ---- 1) PHP flash messages -> sweet alerts ---- */
    function initFlashes() {
        var alerts = Array.prototype.slice.call(document.querySelectorAll('.alert-dismissible'));
        if (!alerts.length) return;

        var chain = Promise.resolve();
        alerts.forEach(function (el) {
            var text = (el.textContent || '').trim();
            var kind = 'info';
            if (el.classList.contains('alert-success')) kind = 'success';
            else if (el.classList.contains('alert-danger')) kind = 'error';
            else if (el.classList.contains('alert-warning')) kind = 'warning';

            el.remove(); /* bootstrap alert hatado, sweet alert dikhayenge */

            if (!text) return;
            chain = chain.then(function () {
                var o = { title: text, text: '' };
                if (kind === 'success') { o.icon = 'success'; o.timer = 3000; o.title = 'Shukriya!'; o.text = text; }
                else if (kind === 'error') { o.icon = 'error'; o.title = 'Oops!'; o.text = text; }
                else if (kind === 'warning') { o.icon = 'warning'; o.title = 'Note:'; o.text = text; }
                else { o.icon = 'info'; o.timer = 3000; o.title = 'Info'; o.text = text; }
                return NuraSwal.fire(o);
            });
        });
    }

    /* ---- 2) data-confirm -> pink confirm dialog ---- */
    function initConfirms() {
        document.querySelectorAll('[data-confirm]').forEach(function (el) {
            el.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopImmediatePropagation();

                var msg = el.getAttribute('data-confirm') || 'Are you sure?';
                var danger = /delete|remove|reject|block|cancel|trash/i.test(msg);
                var pending = el.hasAttribute('data-confirm-pending');
                if (pending) return; /* double dialog se bachne ke liye */

                el.setAttribute('data-confirm-pending', '1');
                NuraSwal.confirm({
                    icon: danger ? 'warning' : 'question',
                    title: danger ? 'Are you sure?' : 'Confirm',
                    text: msg,
                    confirmText: danger ? 'Yes, delete it' : 'Yes, proceed',
                    danger: danger
                }).then(function (ok) {
                    el.removeAttribute('data-confirm-pending');
                    if (!ok) return;
                    NuraEq.show('Working');
                    var form = el.closest('form');
                    if (form) {
                        if (form.requestSubmit) form.requestSubmit(el);
                        else form.submit();
                    } else if (el.tagName === 'A' && el.getAttribute('href')) {
                        window.location.href = el.href;
                    }
                });
            }, true); /* capture phase - pehle pakdo */
        });
    }

    /* ---- 3) har form submit -> equalizer ---- */
    function initFormLoader() {
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!form || form.hasAttribute('data-no-eq')) return;
            if (form.closest('.nswal-modal')) return; /* dialogs ke andar wale forms skip */
            var msg = form.getAttribute('data-eq') || 'Processing your request';
            /* thora der baad check karo ke kisi aur handler ne submit cancel
               to nahi kiya (jaise khali search) - tab equalizer dikhao */
            setTimeout(function () {
                if (e.defaultPrevented) return;
                if (!document.body.contains(form)) return;
                NuraEq.show(msg);
            }, 60);
        }, true);
    }

    /* ---- 4) har internal navigation -> equalizer ---- */
    function initLinkLoader() {
        document.addEventListener('click', function (e) {
            if (e.defaultPrevented) return;
            var a = e.target.closest ? e.target.closest('a') : null;
            if (!a) return;
            if (a.hasAttribute('data-no-eq')) return;
            if (a.target === '_blank' || a.hasAttribute('download')) return;
            if (a.hasAttribute('data-bs-toggle') || a.hasAttribute('data-bs-dismiss')) return;
            if (a.hasAttribute('data-confirm')) return; /* confirm handler khud manage karta hai */
            if (a.closest('.nswal-modal') || a.closest('.eq-overlay')) return;

            var href = a.getAttribute('href');
            if (!href) return;
            var h = href.trim();
            if (h === '' || h.charAt(0) === '#' || h.indexOf('javascript:') === 0) return;
            if (h.indexOf('mailto:') === 0 || h.indexOf('tel:') === 0 || h.indexOf('wa.me') !== -1) return;

            try {
                var u = new URL(a.href, window.location.href);
                if (u.origin !== window.location.origin) return;
                if (u.href === window.location.href) return; /* same page */
            } catch (err) { return; }

            /* 130ms ka delay - bohat fast pages par overlay jhalke nahi,
               slow navigation par equalizer zaroor dikhega */
            setTimeout(function () {
                if (e.defaultPrevented) return;
                NuraEq.show('Loading');
            }, 130);
        });
    }

    /* ---- 5) REAL PAGE-LOAD EQUALIZER ----
       Har page open hote hi overlay foran show hota hai aur WINDOW.LOAD
       (poora page + saari images) hone tak chalta rehta hai - asli
       loading ke saath, fake delay nahi. */
    var LOAD_MSGS = ['Loading', 'Preparing products', 'Fetching images', 'Polishing pixels', 'Almost there'];

    function initRealLoad() {
        if (document.readyState !== 'complete') {
            NuraEq.show(LOAD_MSGS[Math.floor(Math.random() * LOAD_MSGS.length)]);
        }
        window.addEventListener('load', function () { NuraEq.hide(); });
        window.addEventListener('pageshow', function (e) {
            if (e.persisted) NuraEq.hide(); /* back/forward cache se wapas aaye to */
        });
        /* safety: agar koi image hang ho jaye to 8 sec baad foran hide */
        setTimeout(function () { NuraEq.hide(); }, 8000);
    }

    /* ---- 6) LOGIN BOOT SEQUENCE (3 seconds + progress bar) ----
       Login ke baad <body data-boot="customer|admin"> par chalta hai.
       Full-screen pink boot screen: equalizer + bottom progress bar
       jo 0 -> 100% (3 sec) bharta hai + status texts cycle karte hain. */
    function runBoot(type, name) {
        var isAdmin = type === 'admin';
        var msgs = isAdmin
            ? ['Downloading pages', 'Waiting for setup', 'Loading dashboard modules', 'Syncing store data', 'Almost ready']
            : ['Downloading pages', 'Waiting for setup', 'Loading your account', 'Preparing your store', 'Almost ready'];

        var overlay = document.createElement('div');
        overlay.className = 'boot-overlay';
        overlay.innerHTML =
            '<div class="boot-card">' +
                '<div class="boot-hello">' + (isAdmin ? 'Admin Panel' : 'Welcome') + '</div>' +
                '<div class="eq-bars">' +
                    '<span></span><span></span><span></span><span></span>' +
                    '<span></span><span></span><span></span>' +
                '</div>' +
                '<div class="eq-brand">Clean&FairCos <span class="eq-dot">.</span></div>' +
                '<div class="boot-status">Downloading pages...</div>' +
            '</div>' +
            '<div class="boot-progress">' +
                '<div class="boot-progress-track"><div class="boot-progress-fill"></div></div>' +
                '<div class="boot-progress-meta">' +
                    '<span class="boot-label">Setup in progress</span>' +
                    '<span class="boot-pct">0%</span>' +
                '</div>' +
            '</div>';
        document.body.appendChild(overlay);
        requestAnimationFrame(function () {
            requestAnimationFrame(function () { overlay.classList.add('boot-show'); });
        });

        var statusEl = overlay.querySelector('.boot-status');
        var fillEl   = overlay.querySelector('.boot-progress-fill');
        var pctEl    = overlay.querySelector('.boot-pct');

        var DUR = 3000;   /* 3 second boot sequence */
        var t0 = Date.now();
        var finished = false;
        var mi = 0;
        statusEl.textContent = msgs[0] + '...';
        var msgTimer = setInterval(function () {
            mi = (mi + 1) % msgs.length;
            statusEl.textContent = msgs[mi] + '...';
        }, 620);

        function finish() {
            if (finished) return;
            finished = true;
            clearInterval(msgTimer);
            clearInterval(tick);
            overlay.classList.add('boot-done');
            setTimeout(function () {
                overlay.remove();
                NuraSwal.success(
                    isAdmin ? 'Welcome, ' + (name || 'Admin') + '!' : ('Welcome back' + (name ? ', ' + name : '') + '!'),
                    isAdmin ? 'Dashboard ready - aap ka admin panel load ho gaya.' : 'Login successful - happy shopping!'
                );
            }, 320);
        }

        var tick = setInterval(function () {
            var pct = Math.min(100, Math.round(((Date.now() - t0) / DUR) * 100));
            fillEl.style.width = pct + '%';
            pctEl.textContent = pct + '%';
            if (pct >= 100) finish();
        }, 40);

        /* safety: 5s ke baad zabardasti khatam */
        setTimeout(finish, 5000);
    }

    /* ---- BOOT ya REAL-LOAD: script load hote hi decide karo ---- */
    var bootType = document.body ? (document.body.getAttribute('data-boot') || '') : '';
    var bootName = document.body ? (document.body.getAttribute('data-boot-name') || '') : '';
    if (bootType) {
        document.body.removeAttribute('data-boot');
        document.body.removeAttribute('data-boot-name');
        try { runBoot(bootType, bootName); } catch (err) {}
    } else {
        try { initRealLoad(); } catch (err) {}
    }

    document.addEventListener('DOMContentLoaded', function () {
        /* boot chal raha ho to auto-binders thora ruk kar chalein */
        var delay = bootType ? 3400 : 0;
        setTimeout(function () {
            try { initFlashes(); } catch (err) {}
            try { initConfirms(); } catch (err) {}
            try { initFormLoader(); } catch (err) {}
            try { initLinkLoader(); } catch (err) {}
        }, delay);
    });
})();
