(function () {
  'use strict';

  var reduceQuery = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
  var reduce = !!(reduceQuery && reduceQuery.matches);

  // Menu mobile : replié uniquement si le JavaScript fonctionne.
  var header = document.querySelector('[data-header]');
  var toggle = document.querySelector('[data-nav-toggle]');
  if (header && toggle) {
    header.classList.add('js-nav');
    toggle.addEventListener('click', function () {
      var open = header.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && header.classList.contains('is-open')) {
        header.classList.remove('is-open');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.focus();
      }
    });
  }

  // Sélecteur de langue : se ferme au clic extérieur et avec Échap.
  var langMenu = document.querySelector('[data-lang-menu]');
  if (langMenu) {
    document.addEventListener('click', function (event) {
      if (langMenu.open && !langMenu.contains(event.target)) { langMenu.open = false; }
    });
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && langMenu.open) {
        langMenu.open = false;
        langMenu.querySelector('summary').focus();
      }
    });
  }

  // En-tête : la capsule se resserre dès que la page défile.
  if (header) {
    var onScroll = function () { header.classList.toggle('is-scrolled', window.scrollY > 40); };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  // Hero dynamique : diapositives texte + visuel, progression pilotée par l'animation CSS.
  var hero = document.querySelector('[data-hero]');
  if (hero) {
    var slides = hero.querySelectorAll('[data-slide]');
    var visuals = hero.querySelectorAll('[data-visual]');
    var tabs = hero.querySelectorAll('[data-slide-to]');
    var controls = hero.querySelector('[data-hero-controls]');
    var pauseBtn = hero.querySelector('[data-hero-toggle]');
    var live = hero.querySelector('[data-hero-slides]');
    var current = 0;

    var restartProgress = function (index) {
      tabs.forEach(function (tab, i) {
        var bar = tab.querySelector('.hero-progress');
        if (!bar) { return; }
        bar.classList.remove('is-running');
        if (i === index && !reduce) {
          void bar.offsetWidth; // relance l'animation
          bar.classList.add('is-running');
        }
      });
    };

    var go = function (index, fromUser) {
      var count = slides.length;
      current = (index + count) % count;
      slides.forEach(function (el, i) { el.classList.toggle('is-active', i === current); });
      visuals.forEach(function (el, i) { el.classList.toggle('is-active', i === current); });
      tabs.forEach(function (tab, i) { tab.setAttribute('aria-current', i === current ? 'true' : 'false'); });
      if (live) { live.setAttribute('aria-live', fromUser || hero.classList.contains('is-paused') ? 'polite' : 'off'); }
      restartProgress(current);
    };

    if (controls && slides.length > 1 && tabs.length === slides.length) {
      controls.hidden = false;
      tabs.forEach(function (tab, i) {
        tab.addEventListener('click', function () { go(i, true); });
        var bar = tab.querySelector('.hero-progress');
        if (bar) {
          bar.addEventListener('animationend', function () {
            if (i === current) { go(current + 1, false); }
          });
        }
      });
      if (pauseBtn) {
        if (reduce) {
          // Pas de défilement automatique : le bouton pause n'a pas de rôle.
          pauseBtn.hidden = true;
          hero.classList.add('is-paused');
        }
        pauseBtn.addEventListener('click', function () {
          var paused = hero.classList.toggle('is-paused');
          pauseBtn.setAttribute('aria-label', pauseBtn.getAttribute(paused ? 'data-label-play' : 'data-label-pause'));
          if (live) { live.setAttribute('aria-live', paused ? 'polite' : 'off'); }
        });
      }
      // Pause au survol et quand le focus clavier est dans le hero.
      hero.addEventListener('mouseenter', function () { hero.classList.add('is-hover'); });
      hero.addEventListener('mouseleave', function () { hero.classList.remove('is-hover'); });
      hero.addEventListener('focusin', function () { hero.classList.add('is-hover'); });
      hero.addEventListener('focusout', function (event) {
        if (!hero.contains(event.relatedTarget)) { hero.classList.remove('is-hover'); }
      });
      go(0, false);
    }
  }

  // Curseur personnalisé : souris uniquement (jamais sur écran tactile).
  if (window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches && window.requestAnimationFrame) {
    var root = document.documentElement;
    var ring = document.createElement('span');
    var label = document.createElement('span');
    var dot = document.createElement('span');
    ring.className = 'cursor-ring';
    dot.className = 'cursor-dot';
    ring.setAttribute('aria-hidden', 'true');
    dot.setAttribute('aria-hidden', 'true');
    ring.appendChild(label);
    document.body.appendChild(ring);
    document.body.appendChild(dot);
    root.classList.add('has-cursor');

    var pos = { x: -100, y: -100 };
    var ringPos = { x: -100, y: -100 };
    var started = false;

    document.addEventListener('mousemove', function (event) {
      pos.x = event.clientX;
      pos.y = event.clientY;
      if (!started) { ringPos.x = pos.x; ringPos.y = pos.y; started = true; }
      root.classList.add('cursor-on');
      var target = event.target && event.target.closest ? event.target : null;
      var field = target && target.closest('input, textarea, select');
      var labelled = target && target.closest('[data-cursor]');
      var link = target && target.closest('a, button, summary, label');
      root.classList.toggle('cursor-off', !!field);
      ring.classList.toggle('is-label', !!labelled && !field);
      ring.classList.toggle('is-link', !labelled && !!link && !field);
      label.textContent = labelled ? labelled.getAttribute('data-cursor') : '';
    }, { passive: true });
    document.documentElement.addEventListener('mouseleave', function () { root.classList.remove('cursor-on'); });
    document.addEventListener('mousedown', function () { ring.classList.add('is-down'); });
    document.addEventListener('mouseup', function () { ring.classList.remove('is-down'); });

    var tick = function () {
      var k = reduceQuery && reduceQuery.matches ? 1 : 0.18;
      ringPos.x += (pos.x - ringPos.x) * k;
      ringPos.y += (pos.y - ringPos.y) * k;
      dot.style.transform = 'translate3d(' + pos.x + 'px,' + pos.y + 'px,0)';
      ring.style.transform = 'translate3d(' + ringPos.x + 'px,' + ringPos.y + 'px,0)';
      window.requestAnimationFrame(tick);
    };
    window.requestAnimationFrame(tick);
  }

  // Halo qui suit le pointeur sur les cartes de services (souris uniquement).
  if (!reduce && window.matchMedia && window.matchMedia('(hover: hover)').matches) {
    document.querySelectorAll('.service-card').forEach(function (card) {
      card.addEventListener('pointermove', function (event) {
        var rect = card.getBoundingClientRect();
        card.style.setProperty('--mx', (event.clientX - rect.left) + 'px');
        card.style.setProperty('--my', (event.clientY - rect.top) + 'px');
      });
    });
  }

  // Apparition douce au défilement (désactivée si l'utilisateur réduit les animations).
  if (!reduce && 'IntersectionObserver' in window) {
    var targets = document.querySelectorAll('.card, .step, .section-head, .cta-inner, .empty-state, .story, .mission, .value, .city-card, .logo-grid');
    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
          // Retire les classes une fois l'animation terminée (préserve les effets au survol).
          setTimeout(function (el) { el.classList.remove('reveal', 'is-visible'); }, 1300, entry.target);
        }
      });
    }, { rootMargin: '0px 0px -8% 0px' });
    targets.forEach(function (el) {
      var rect = el.getBoundingClientRect();
      if (rect.top > window.innerHeight) {
        el.classList.add('reveal');
        observer.observe(el);
      }
    });
  }

  // Place le focus sur le résumé d'erreurs du formulaire.
  var summary = document.querySelector('[data-autofocus]');
  if (summary) {
    summary.focus();
  }
})();
