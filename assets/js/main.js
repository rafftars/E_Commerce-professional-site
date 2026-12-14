/* ============================================================
   CLEAN&FAIRCOS - MAIN.JS (storefront)
   Light helper JavaScript - poora cart/forms server side (PHP)
   handle hota hai, ye sirf UI polish ke liye hai.
   ============================================================ */

document.addEventListener('DOMContentLoaded', function () {

    /* 1) Flash alerts auto hide (5 sec baad) */
    document.querySelectorAll('.alert-dismissible').forEach(function (el) {
        setTimeout(function () {
            try { bootstrap.Alert.getOrCreateInstance(el).close(); } catch (e) {}
        }, 5000);
    });

    /* 2) Quantity +/- buttons (product page aur cart dono me) */
    document.querySelectorAll('[data-qty-target]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.getAttribute('data-qty-target'));
            if (!input) return;
            var min = parseInt(input.min || '1', 10);
            var max = parseInt(input.max || '99', 10);
            var val = parseInt(input.value || '1', 10) + (btn.getAttribute('data-step') === '+' ? 1 : -1);
            input.value = Math.min(max, Math.max(min, val));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        });
    });

    /* 3) Back-to-top button */
    var backTop = document.querySelector('.back-top');
    if (backTop) {
        window.addEventListener('scroll', function () {
            backTop.classList.toggle('show', window.scrollY > 400);
        });
        backTop.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    /* 4) Search form: khali search submit na ho */
    var searchForm = document.querySelector('.header-search');
    if (searchForm) {
        searchForm.addEventListener('submit', function (e) {
            var q = searchForm.querySelector('input[name="q"]');
            if (q && q.value.trim() === '') { e.preventDefault(); q.focus(); }
        });
    }

    /* 5) Sort dropdown auto-submit (shop page) */
    var sortSel = document.getElementById('sortSelect');
    if (sortSel) {
        sortSel.addEventListener('change', function () { sortSel.form.submit(); });
    }
});
