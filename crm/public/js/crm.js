/* Persomy CRM — comportements sans script inline (CSP stricte). */
(function () {
    'use strict';
    // Menu latéral sur mobile.
    document.querySelectorAll('[data-menu]').forEach(function (btn) {
        var side = document.getElementById(btn.getAttribute('aria-controls'));
        if (!side) return;
        btn.addEventListener('click', function () {
            var open = side.classList.toggle('open');
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && side.classList.contains('open')) {
                side.classList.remove('open');
                btn.setAttribute('aria-expanded', 'false');
                btn.focus();
            }
        });
    });
    // Confirmation avant les actions sensibles : <form data-confirm="Message">.
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!window.confirm(form.getAttribute('data-confirm'))) e.preventDefault();
        });
    });
})();
