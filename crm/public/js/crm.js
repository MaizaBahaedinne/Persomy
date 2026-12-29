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
    // Menu latéral : replié en rail d'icônes (écran large, mémorisé dans un cookie) ou panneau glissant (écran étroit).
    var body = document.body;
    var narrow = window.matchMedia('(max-width: 960px)');
    var backdrop = document.querySelector('[data-side-close]');
    function setMobileOpen(open, btn) {
        body.classList.toggle('side-open', open);
        if (backdrop) backdrop.hidden = !open;
        if (btn) btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    document.querySelectorAll('[data-side-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            if (narrow.matches) {
                setMobileOpen(!body.classList.contains('side-open'), btn);
                return;
            }
            var collapsed = body.classList.toggle('side-collapsed');
            btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            document.cookie = 'crm_sidebar=' + (collapsed ? 'collapsed' : 'open') + '; path=/; max-age=31536000; samesite=lax' + (location.protocol === 'https:' ? '; secure' : '');
        });
        narrow.addEventListener('change', function () {
            setMobileOpen(false);
            btn.setAttribute('aria-expanded', narrow.matches ? 'false' : (body.classList.contains('side-collapsed') ? 'false' : 'true'));
        });
        if (narrow.matches) btn.setAttribute('aria-expanded', 'false');
    });
    if (backdrop) backdrop.addEventListener('click', function () { setMobileOpen(false, document.querySelector('[data-side-toggle]')); });

    // Menus déroulants (details) : un seul ouvert, fermeture au clic extérieur et avec Échap.
    var dropdowns = Array.prototype.slice.call(document.querySelectorAll('details[data-dropdown]'));
    dropdowns.forEach(function (d) {
        d.addEventListener('toggle', function () {
            if (d.open) dropdowns.forEach(function (o) { if (o !== d) o.open = false; });
        });
    });
    document.addEventListener('click', function (e) {
        dropdowns.forEach(function (d) { if (d.open && !d.contains(e.target)) d.open = false; });
    });
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        dropdowns.forEach(function (d) {
            if (d.open) { d.open = false; var s = d.querySelector('summary'); if (s) s.focus(); }
        });
        if (body.classList.contains('side-open')) {
            var t = document.querySelector('[data-side-toggle]');
            setMobileOpen(false, t);
            if (t) t.focus();
        }
    });

    // Copie d'une valeur (codes couleur de la charte).
    var copyStatus = document.querySelector('[data-copy-status]');
    document.querySelectorAll('[data-copy]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!navigator.clipboard) return;
            navigator.clipboard.writeText(btn.getAttribute('data-copy')).then(function () {
                btn.classList.add('copied');
                if (copyStatus) copyStatus.textContent = copyStatus.getAttribute('data-copied') + ' ' + btn.getAttribute('data-copy');
                setTimeout(function () { btn.classList.remove('copied'); }, 1400);
            });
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

    // Factures périodiques : le nombre et l'unité ne s'affichent que pour une périodicité personnalisée.
    document.querySelectorAll('select[data-frequency]').forEach(function (select) {
        var custom = select.form && select.form.querySelector('[data-custom-interval]');
        if (!custom) return;
        var sync = function () { custom.hidden = select.value !== 'custom'; };
        select.addEventListener('change', sync);
        sync();
    });

    // Projets : glisser-déposer des tâches entre les colonnes (les boutons ← → restent la voie sans JavaScript).
    var board = document.querySelector('[data-board]');
    if (board && window.fetch) {
        var token = (document.querySelector('meta[name="csrf-token"]') || {}).content;
        var dragged = null;
        var counts = function () {
            board.querySelectorAll('[data-column]').forEach(function (col) {
                var n = col.querySelector('[data-count]');
                if (n) n.textContent = String(col.querySelectorAll('.task-card').length);
            });
        };
        board.addEventListener('dragstart', function (e) {
            var card = e.target.closest && e.target.closest('[data-task]');
            if (!card) return;
            dragged = card;
            card.classList.add('dragging');
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', card.getAttribute('data-task'));
        });
        board.addEventListener('dragend', function () {
            if (dragged) dragged.classList.remove('dragging');
            board.querySelectorAll('.over').forEach(function (z) { z.classList.remove('over'); });
            dragged = null;
        });
        board.querySelectorAll('[data-drop]').forEach(function (zone) {
            zone.addEventListener('dragover', function (e) { if (dragged) { e.preventDefault(); zone.classList.add('over'); } });
            zone.addEventListener('dragleave', function () { zone.classList.remove('over'); });
            zone.addEventListener('drop', function (e) {
                e.preventDefault();
                zone.classList.remove('over');
                if (!dragged) return;
                var card = dragged;
                var from = card.parentNode;
                var status = zone.closest('[data-column]').getAttribute('data-column');
                if (from === zone) return;
                zone.appendChild(card);
                counts();
                var body = new FormData();
                body.append('status', status);
                fetch(card.getAttribute('data-task'), {
                    method: 'POST', body: body, credentials: 'same-origin',
                    headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                }).then(function (r) { if (!r.ok) throw new Error(String(r.status)); return r.json(); })
                  .then(function (data) {
                      var holder = document.querySelector('[data-progress]');
                      if (holder && typeof data.progress === 'number') {
                          var bar = holder.querySelector('progress');
                          var pct = holder.querySelector('.progress-pct');
                          if (bar) { bar.value = data.progress; bar.textContent = data.progress + ' %'; }
                          if (pct) pct.textContent = data.progress + ' %';
                      }
                  })
                  .catch(function () {
                      from.appendChild(card);
                      counts();
                      var err = document.querySelector('[data-board-error]');
                      if (err) err.hidden = false;
                  });
            });
        });
    }
})();
