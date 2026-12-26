/* ==========================================================================
   SOUND — app.js
   Navigation, overlays, search, rails, reveal animations and small UI helpers.
   ========================================================================== */
(function () {
    'use strict';

    var doc = document;
    var root = doc.documentElement;
    root.classList.add('js');

    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var focusableSelector = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

    function $(selector, context) { return (context || doc).querySelector(selector); }
    function $all(selector, context) { return Array.prototype.slice.call((context || doc).querySelectorAll(selector)); }

    function trapFocus(container, event) {
        if (event.key !== 'Tab') { return; }
        var nodes = $all(focusableSelector, container).filter(function (el) {
            return el.offsetParent !== null || el === doc.activeElement;
        });
        if (!nodes.length) { return; }
        var first = nodes[0];
        var last = nodes[nodes.length - 1];
        if (event.shiftKey && doc.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && doc.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    }

    /* ----------------------------------------------------------------------
       Header on scroll
       ---------------------------------------------------------------------- */
    var header = $('[data-site-header]');
    if (header) {
        var updateHeader = function () {
            header.classList.toggle('is-scrolled', window.scrollY > 24);
        };
        updateHeader();
        window.addEventListener('scroll', updateHeader, { passive: true });
    }

    /* ----------------------------------------------------------------------
       Mobile menu
       ---------------------------------------------------------------------- */
    var menu = $('[data-mobile-menu]');
    var menuToggle = $('.js-menu-toggle');
    var menuLabel = menuToggle ? $('.nav-toggle__label', menuToggle) : null;

    function setMenu(open) {
        if (!menu || !menuToggle) { return; }
        menu.classList.toggle('is-open', open);
        menu.setAttribute('aria-hidden', open ? 'false' : 'true');
        menuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        menuToggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
        if (menuLabel) { menuLabel.textContent = open ? 'Close' : 'Menu'; }
        if (header) { header.classList.toggle('is-menu-open', open); }
        doc.body.classList.toggle('menu-open', open);
        if (open) {
            var firstLink = $('a, button', menu);
            if (firstLink) { window.setTimeout(function () { firstLink.focus(); }, 180); }
        }
    }

    if (menu && menuToggle) {
        menuToggle.addEventListener('click', function () {
            setMenu(!menu.classList.contains('is-open'));
        });
        menu.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                setMenu(false);
                menuToggle.focus();
            } else {
                trapFocus(menu, event);
            }
        });
        window.addEventListener('resize', function () {
            if (window.innerWidth >= 992 && menu.classList.contains('is-open')) { setMenu(false); }
        });
    }

    /* ----------------------------------------------------------------------
       Search overlay
       ---------------------------------------------------------------------- */
    var searchOverlay = $('[data-search-overlay]');
    if (searchOverlay) {
        var searchInput = $('[data-search-input]', searchOverlay);
        var searchResults = $('[data-search-results]', searchOverlay);
        var searchStatus = $('[data-search-status]', searchOverlay);
        var searchDefault = $('[data-search-default]', searchOverlay);
        var searchEndpoint = searchOverlay.getAttribute('data-search-endpoint') || 'api/search.php';
        var searchTimer = null;
        var searchController = null;
        var searchSequence = 0;
        var lastFocused = null;

        var openSearch = function () {
            lastFocused = doc.activeElement;
            if (menu && menu.classList.contains('is-open')) { setMenu(false); }
            searchOverlay.classList.add('is-open');
            searchOverlay.setAttribute('aria-hidden', 'false');
            doc.body.classList.add('search-open');
            $all('.js-search-open').forEach(function (btn) { btn.setAttribute('aria-expanded', 'true'); });
            window.setTimeout(function () { if (searchInput) { searchInput.focus(); searchInput.select(); } }, 180);
        };

        var closeSearch = function () {
            searchOverlay.classList.remove('is-open');
            searchOverlay.setAttribute('aria-hidden', 'true');
            doc.body.classList.remove('search-open');
            $all('.js-search-open').forEach(function (btn) { btn.setAttribute('aria-expanded', 'false'); });
            if (lastFocused && typeof lastFocused.focus === 'function') { lastFocused.focus(); }
        };

        $all('.js-search-open').forEach(function (btn) {
            btn.setAttribute('aria-expanded', 'false');
            btn.addEventListener('click', openSearch);
        });
        $all('.js-search-close', searchOverlay).forEach(function (btn) {
            btn.addEventListener('click', closeSearch);
        });
        searchOverlay.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') { closeSearch(); } else { trapFocus(searchOverlay, event); }
        });

        var resetSearchUI = function () {
            if (searchResults) { searchResults.textContent = ''; }
            if (searchDefault) { searchDefault.hidden = false; }
            if (searchStatus) { searchStatus.textContent = 'Start typing to search the catalogue.'; }
        };

        var renderSearch = function (data, query) {
            if (!searchResults || !searchStatus) { return; }
            searchResults.textContent = '';
            var total = typeof data.total === 'number' ? data.total : 0;
            var groups = Array.isArray(data.groups) ? data.groups : [];

            if (!total || !groups.length) {
                searchStatus.textContent = 'No results for "' + query + '".';
                var empty = doc.createElement('p');
                empty.className = 'search-empty';
                empty.appendChild(doc.createTextNode('Nothing matched that search. Try an artist, an album title or a genre such as '));
                var strong = doc.createElement('strong');
                strong.textContent = 'Dream Pop';
                empty.appendChild(strong);
                empty.appendChild(doc.createTextNode('.'));
                searchResults.appendChild(empty);
                return;
            }

            searchStatus.textContent = total + (total === 1 ? ' result' : ' results') + ' for "' + query + '"';

            groups.forEach(function (group) {
                var section = doc.createElement('section');
                section.className = 'search-group';

                var head = doc.createElement('div');
                head.className = 'search-group__head';
                var label = doc.createElement('p');
                label.className = 'eyebrow';
                label.textContent = group.label;
                var count = doc.createElement('span');
                count.className = 'eyebrow';
                count.textContent = group.items.length;
                head.appendChild(label);
                head.appendChild(count);
                section.appendChild(head);

                group.items.forEach(function (item) {
                    var link = doc.createElement('a');
                    link.className = 'search-result';
                    link.href = item.url;

                    var img = doc.createElement('img');
                    img.className = 'search-result__thumb';
                    img.src = item.image;
                    img.alt = '';
                    img.width = 52;
                    img.height = 52;
                    img.loading = 'lazy';

                    var body = doc.createElement('div');
                    var title = doc.createElement('p');
                    title.className = 'search-result__title';
                    title.textContent = item.title;
                    var sub = doc.createElement('p');
                    sub.className = 'search-result__sub';
                    sub.textContent = item.subtitle || '';
                    body.appendChild(title);
                    body.appendChild(sub);

                    var meta = doc.createElement('span');
                    meta.className = 'search-result__meta';
                    meta.textContent = item.meta || '';

                    link.appendChild(img);
                    link.appendChild(body);
                    link.appendChild(meta);
                    section.appendChild(link);
                });

                searchResults.appendChild(section);
            });
        };

        var runSearch = function (query) {
            if (!query || query.length < 2) {
                resetSearchUI();
                if (searchStatus && query.length === 1) { searchStatus.textContent = 'Keep typing…'; }
                return;
            }
            if (searchDefault) { searchDefault.hidden = true; }
            if (searchController) { searchController.abort(); }
            searchController = ('AbortController' in window) ? new AbortController() : null;
            var sequence = ++searchSequence;
            if (searchStatus) { searchStatus.textContent = 'Searching…'; }

            fetch(searchEndpoint + '?q=' + encodeURIComponent(query), {
                headers: { 'Accept': 'application/json' },
                signal: searchController ? searchController.signal : undefined
            })
                .then(function (response) {
                    if (!response.ok) { throw new Error('Search failed'); }
                    return response.json();
                })
                .then(function (data) {
                    if (sequence !== searchSequence) { return; }
                    renderSearch(data, query);
                })
                .catch(function (error) {
                    if (error && error.name === 'AbortError') { return; }
                    if (sequence !== searchSequence) { return; }
                    if (searchResults) { searchResults.textContent = ''; }
                    if (searchStatus) { searchStatus.textContent = 'Search is unavailable right now. Press Enter to try the full search page.'; }
                });
        };

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                var query = searchInput.value.trim();
                window.clearTimeout(searchTimer);
                if (query.length < 2) { runSearch(query); return; }
                if (searchStatus) { searchStatus.textContent = 'Searching…'; }
                if (searchDefault) { searchDefault.hidden = true; }
                searchTimer = window.setTimeout(function () { runSearch(query); }, 220);
            });
        }
    }

    /* ----------------------------------------------------------------------
       Horizontal rails (Trending music)
       ---------------------------------------------------------------------- */
    $all('[data-rail]').forEach(function (rail) {
        var nextBtn = $('[data-rail-next="' + rail.id + '"]');
        var prevBtn = $('[data-rail-prev="' + rail.id + '"]');

        var stepSize = function () {
            var first = rail.querySelector('.song-card, .album-card');
            if (!first) { return rail.clientWidth * 0.8; }
            var styles = window.getComputedStyle(rail.querySelector('.h-rail__track') || rail);
            var gap = parseFloat(styles.columnGap || styles.gap || '22') || 22;
            return (first.getBoundingClientRect().width + gap) * 2;
        };
        var update = function () {
            var max = rail.scrollWidth - rail.clientWidth - 2;
            if (prevBtn) { prevBtn.disabled = rail.scrollLeft <= 2; }
            if (nextBtn) { nextBtn.disabled = rail.scrollLeft >= max; }
        };
        var scrollRail = function (direction) {
            rail.scrollBy({ left: direction * stepSize(), behavior: reduceMotion ? 'auto' : 'smooth' });
        };
        if (nextBtn) { nextBtn.addEventListener('click', function () { scrollRail(1); }); }
        if (prevBtn) { prevBtn.addEventListener('click', function () { scrollRail(-1); }); }
        rail.addEventListener('scroll', update, { passive: true });
        window.addEventListener('resize', update);
        window.setTimeout(update, 60);
        window.addEventListener('load', update);
    });

    /* ----------------------------------------------------------------------
       Scroll reveal
       ---------------------------------------------------------------------- */
    var revealItems = $all('.reveal');
    if (revealItems.length) {
        if (reduceMotion || !('IntersectionObserver' in window)) {
            revealItems.forEach(function (el) { el.classList.add('is-visible'); });
        } else {
            var observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, { rootMargin: '0px 0px -7% 0px', threshold: 0.06 });
            revealItems.forEach(function (el) { observer.observe(el); });
        }
    }

    /* ----------------------------------------------------------------------
       Flash messages
       ---------------------------------------------------------------------- */
    var flashStack = $('.flash-stack');
    if (flashStack) {
        var dismissFlash = function (flash) {
            if (!flash || flash.classList.contains('is-hiding')) { return; }
            flash.classList.add('is-hiding');
            window.setTimeout(function () {
                if (flash.parentNode) { flash.parentNode.removeChild(flash); }
                if (flashStack && !flashStack.children.length) { flashStack.parentNode.removeChild(flashStack); }
            }, 320);
        };
        $all('.flash', flashStack).forEach(function (flash) {
            var close = $('.flash__close', flash);
            if (close) { close.addEventListener('click', function () { dismissFlash(flash); }); }
            window.setTimeout(function () { dismissFlash(flash); }, 7000);
        });
    }

    /* ----------------------------------------------------------------------
       Password visibility toggles
       ---------------------------------------------------------------------- */
    $all('[data-toggle-password]').forEach(function (button) {
        var target = doc.getElementById(button.getAttribute('data-toggle-password'));
        if (!target) { return; }
        button.addEventListener('click', function () {
            var show = target.type === 'password';
            target.type = show ? 'text' : 'password';
            button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            var icon = $('i', button);
            if (icon) {
                icon.classList.toggle('bi-eye', !show);
                icon.classList.toggle('bi-eye-slash', show);
            }
        });
    });

    /* ----------------------------------------------------------------------
       Filter selects submit their form on change
       ---------------------------------------------------------------------- */
    $all('select[data-auto-submit]').forEach(function (select) {
        select.addEventListener('change', function () {
            if (select.form) { select.form.submit(); }
        });
    });
})();
