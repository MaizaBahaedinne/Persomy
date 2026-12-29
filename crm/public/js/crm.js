/* Persomy CRM — comportements sans script inline (CSP stricte). */
(function () {
    'use strict';
    document.documentElement.classList.add('js');
    // Listes qui s'appliquent dès qu'on change la valeur (le bouton reste disponible sans JavaScript).
    document.querySelectorAll('select[data-autosubmit]').forEach(function (select) {
        select.addEventListener('change', function () { if (select.form) select.form.requestSubmit(); });
    });
    // Champs à copier (lien d'invitation, flux iCal) : tout sélectionner au clic.
    document.querySelectorAll('input[data-select]').forEach(function (input) {
        input.addEventListener('focus', function () { input.select(); });
    });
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
    // Éditeur de lignes du devis : ajout, suppression, remplissage depuis le catalogue, total indicatif.
    // Le serveur recalcule tout ; sans JavaScript, le formulaire reste utilisable (lignes vides ignorées).
    document.querySelectorAll('form[data-quote-form]').forEach(function (form) {
        var body = form.querySelector('[data-lines]');
        var tpl = form.querySelector('template[data-line-template]');
        var addBtn = form.querySelector('[data-add-line]');
        var estimate = form.querySelector('[data-estimate]');
        var catalogEl = form.querySelector('[data-catalog]');
        var catalog = {};
        try { JSON.parse(catalogEl ? catalogEl.textContent : '[]').forEach(function (p) { catalog[p.id] = p; }); } catch (e) { /* catalogue illisible : saisie libre */ }
        var counter = body.querySelectorAll('[data-line]').length;
        var num = function (v) { var n = parseFloat(String(v || '').replace(/[\s\u00a0\u202f]/g, '').replace(',', '.')); return isNaN(n) ? 0 : n; };
        var field = function (row, name) { return row.querySelector('[data-field="' + name + '"]'); };
        var lang = document.documentElement.lang || 'fr';
        var fmt = function (n) { return n.toLocaleString(lang === 'ar' ? 'fr' : lang, { minimumFractionDigits: 3, maximumFractionDigits: 3 }); };

        function refresh() {
            var total = 0;
            body.querySelectorAll('[data-line]').forEach(function (row) {
                var section = field(row, 'kind').value === 'section';
                row.classList.toggle('is-section', section);
                var cell = field(row, 'total');
                if (section || field(row, 'description').value.trim() === '') { cell.textContent = ''; return; }
                var line = num(field(row, 'quantity').value) * num(field(row, 'price').value) * (1 - num(field(row, 'discount').value) / 100);
                total += line;
                cell.textContent = fmt(line);
            });
            var gd = form.querySelector('[data-field="global-discount"]');
            total = total * (1 - num(gd ? gd.value : 0) / 100);
            var cur = form.querySelector('[data-field="currency"]');
            if (estimate) estimate.textContent = fmt(total) + ' ' + (cur ? cur.value : '');
        }
        function wire(row) {
            var rm = row.querySelector('[data-remove-line]');
            if (rm) {
                rm.hidden = false;
                rm.addEventListener('click', function () { row.remove(); refresh(); });
            }
            var product = field(row, 'product');
            if (product) {
                product.addEventListener('change', function () {
                    var p = catalog[product.value];
                    if (!p) return;
                    field(row, 'description').value = p.description;
                    field(row, 'price').value = p.price;
                    field(row, 'unit').value = p.unit;
                    if (p.tax) field(row, 'tax').value = String(p.tax);
                    refresh();
                });
            }
        }
        body.querySelectorAll('[data-line]').forEach(wire);
        if (tpl && addBtn) {
            addBtn.hidden = false;
            addBtn.addEventListener('click', function () {
                var html = tpl.innerHTML.replace(/__i__/g, String(counter++));
                var holder = document.createElement('tbody');
                holder.innerHTML = html;
                var row = holder.querySelector('[data-line]');
                body.appendChild(row);
                wire(row);
                refresh();
                field(row, 'description').focus();
            });
        }
        form.addEventListener('input', refresh);
        form.addEventListener('change', refresh);
        refresh();
    });
})();
