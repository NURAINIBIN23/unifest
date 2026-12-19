/* UniFest – small progressive enhancements (the site works without JS). */
(function () {
    'use strict';

    // ---- Mobile navigation (hamburger) ----
    var toggle = document.querySelector('.nav-toggle');
    var header = document.querySelector('.site-header');
    if (toggle && header) {
        var setOpen = function (open) {
            header.classList.toggle('nav-open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
        };
        toggle.addEventListener('click', function () {
            setOpen(!header.classList.contains('nav-open'));
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') setOpen(false);
        });
        document.addEventListener('click', function (e) {
            if (!header.contains(e.target)) setOpen(false);
        });
        window.addEventListener('resize', function () {
            if (window.innerWidth > 900) setOpen(false);
        });
    }

    // ---- Live search on the home page ----
    // Filters the cards already on the page while typing; pressing Enter
    // still submits the form for a full server-side search.
    var input = document.querySelector('[data-live-search]');
    if (input) {
        var cards = Array.prototype.slice.call(document.querySelectorAll('[data-search]'));
        var counter = document.querySelector('[data-result-count]');
        var empty = document.querySelector('[data-live-empty]');
        var sections = Array.prototype.slice.call(document.querySelectorAll('[data-live-section]'));
        var timer;

        var apply = function () {
            var terms = input.value.toLowerCase().trim().split(/\s+/).filter(Boolean);
            var shown = 0;
            cards.forEach(function (card) {
                var text = card.getAttribute('data-search');
                var match = terms.every(function (t) { return text.indexOf(t) !== -1; });
                card.classList.toggle('is-hidden', !match);
                if (match) shown++;
            });
            sections.forEach(function (sec) {
                sec.hidden = sec.querySelectorAll('[data-search]:not(.is-hidden)').length === 0;
            });
            if (counter) counter.textContent = shown + (shown === 1 ? ' event' : ' events');
            if (empty) empty.hidden = shown !== 0;
        };

        input.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(apply, 120);
        });
    }
})();
