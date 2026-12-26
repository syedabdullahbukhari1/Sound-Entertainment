/* ==========================================================================
   SOUND Admin — admin.js
   Sidebar drawer, confirmations, previews, dependent selects and small helpers.
   ========================================================================== */
(function () {
    'use strict';

    var doc = document;
    var body = doc.body;

    /* Mobile sidebar drawer ------------------------------------------------ */
    var sidebar = doc.querySelector('[data-sidebar]');
    var overlay = doc.querySelector('[data-sidebar-overlay]');
    var toggles = Array.prototype.slice.call(doc.querySelectorAll('[data-sidebar-toggle]'));

    function setSidebar(open) {
        if (!sidebar) { return; }
        body.classList.toggle('adm-sidebar-open', open);
        if (overlay) { overlay.hidden = !open; }
        toggles.forEach(function (btn) { btn.setAttribute('aria-expanded', open ? 'true' : 'false'); });
        if (open) {
            var first = sidebar.querySelector('a, button');
            if (first) { window.setTimeout(function () { first.focus(); }, 160); }
        }
    }

    toggles.forEach(function (btn) {
        btn.addEventListener('click', function () { setSidebar(!body.classList.contains('adm-sidebar-open')); });
    });
    doc.querySelectorAll('[data-sidebar-close]').forEach(function (btn) {
        btn.addEventListener('click', function () { setSidebar(false); });
    });
    if (overlay) { overlay.addEventListener('click', function () { setSidebar(false); }); }
    doc.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && body.classList.contains('adm-sidebar-open')) {
            setSidebar(false);
            if (toggles[0]) { toggles[0].focus(); }
        }
    });
    window.addEventListener('resize', function () {
        if (window.innerWidth > 1024 && body.classList.contains('adm-sidebar-open')) { setSidebar(false); }
    });

    /* Confirm before destructive submits ---------------------------------- */
    doc.addEventListener('submit', function (event) {
        var submitter = event.submitter || null;
        var button = submitter || null;
        if (!button) {
            var active = doc.activeElement;
            if (active && active.form === event.target) { button = active; }
        }
        if (button && button.dataset && button.dataset.confirm) {
            if (!window.confirm(button.dataset.confirm)) {
                event.preventDefault();
            }
        }
    }, true);

    /* Flash dismiss -------------------------------------------------------- */
    doc.querySelectorAll('[data-dismiss-flash]').forEach(function (button) {
        button.addEventListener('click', function () {
            var flash = button.closest('.adm-flash');
            if (flash && flash.parentNode) { flash.parentNode.removeChild(flash); }
        });
    });

    /* Password visibility -------------------------------------------------- */
    doc.querySelectorAll('[data-toggle-password]').forEach(function (button) {
        var target = doc.getElementById(button.getAttribute('data-toggle-password'));
        if (!target) { return; }
        button.addEventListener('click', function () {
            var show = target.type === 'password';
            target.type = show ? 'text' : 'password';
            button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            var icon = button.querySelector('i');
            if (icon) {
                icon.classList.toggle('bi-eye', !show);
                icon.classList.toggle('bi-eye-slash', show);
            }
        });
    });

    /* Image previews ------------------------------------------------------- */
    doc.querySelectorAll('[data-image-input]').forEach(function (input) {
        var form = input.closest('form');
        var wrap = form ? form.querySelector('[data-image-preview-wrap]') : null;
        var preview = wrap ? wrap.querySelector('[data-image-preview]') : null;
        if (!wrap || !preview) { return; }
        var objectUrl = null;
        input.addEventListener('change', function () {
            var file = input.files && input.files[0];
            if (!file || !/^image\//.test(file.type)) { return; }
            if (objectUrl) { URL.revokeObjectURL(objectUrl); }
            objectUrl = URL.createObjectURL(file);
            preview.src = objectUrl;
            wrap.classList.remove('is-empty');
        });
    });

    /* Dependency select: albums filtered by artist ------------------------- */
    doc.querySelectorAll('form').forEach(function (form) {
        var artistSelect = form.querySelector('[data-artist-select]');
        var albumSelect = form.querySelector('[data-album-select]');
        if (!artistSelect || !albumSelect) { return; }
        var options = Array.prototype.slice.call(albumSelect.options);

        function syncAlbums() {
            var artist = artistSelect.value;
            var selectedVisible = false;
            options.forEach(function (opt) {
                var owner = opt.getAttribute('data-artist-id');
                var universal = !owner && (opt.value === '' || opt.value === '0');
                var show = universal || !artist || owner === artist;
                opt.hidden = !show;
                opt.disabled = !show;
                if (opt.selected && show) { selectedVisible = true; }
            });
            if (!selectedVisible) {
                var fallback = options.find(function (opt) { return !opt.disabled; });
                if (fallback) { albumSelect.value = fallback.value; }
            }
        }

        artistSelect.addEventListener('change', syncAlbums);
        syncAlbums();
    });

    /* Trending rank follows the trending checkbox -------------------------- */
    var trendingToggle = doc.querySelector('[data-trending-toggle]');
    var trendingRank = doc.getElementById('trending_rank');
    if (trendingToggle && trendingRank) {
        var syncTrending = function () {
            trendingRank.disabled = !trendingToggle.checked;
            var field = trendingRank.closest('.adm-field');
            if (field) { field.style.opacity = trendingToggle.checked ? '1' : '.45'; }
        };
        trendingToggle.addEventListener('change', syncTrending);
        syncTrending();
    }

    /* Duration helper ------------------------------------------------------ */
    function formatDuration(seconds) {
        seconds = Math.max(0, Math.round(seconds));
        var m = Math.floor(seconds / 60);
        var s = seconds % 60;
        return m + ':' + (s < 10 ? '0' : '') + s;
    }

    function bindDuration(form) {
        var input = form.querySelector('[data-duration-input]');
        var hint = form.querySelector('[data-duration-hint]');
        if (!input) { return; }
        if (hint) {
            var updateHint = function () {
                var value = parseInt(input.value, 10);
                hint.textContent = 'Shown as ' + (value > 0 ? formatDuration(value) : '0:00');
            };
            input.addEventListener('input', updateHint);
            updateHint();
        }
        var mediaInput = form.querySelector('[data-audio-input], [data-video-input]');
        if (!mediaInput) { return; }
        mediaInput.addEventListener('change', function () {
            var file = mediaInput.files && mediaInput.files[0];
            if (!file) { return; }
            var url = URL.createObjectURL(file);
            var probe = mediaInput.hasAttribute('data-audio-input') ? new Audio() : doc.createElement('video');
            probe.preload = 'metadata';
            var done = function () {
                if (isFinite(probe.duration) && probe.duration > 0) {
                    var seconds = Math.round(probe.duration);
                    input.value = seconds;
                    if (hint) { hint.textContent = 'Detected ' + formatDuration(seconds) + ' from the uploaded file.'; }
                }
                probe.removeAttribute('src');
                URL.revokeObjectURL(url);
            };
            probe.addEventListener('loadedmetadata', done, { once: true });
            probe.addEventListener('error', function () { URL.revokeObjectURL(url); }, { once: true });
            probe.src = url;
        });
    }
    doc.querySelectorAll('form').forEach(bindDuration);

    /* Media library kind → accept filter ----------------------------------- */
    var kindSelect = doc.querySelector('[data-media-kind]');
    var mediaFile = doc.querySelector('[data-media-file]');
    if (kindSelect && mediaFile) {
        var accepts = {
            image: 'image/jpeg,image/png,image/webp',
            audio: '.mp3,.wav,.ogg,.m4a,audio/*',
            video: '.mp4,.webm,video/mp4,video/webm'
        };
        var syncAccept = function () { mediaFile.setAttribute('accept', accepts[kindSelect.value] || ''); };
        kindSelect.addEventListener('change', syncAccept);
        syncAccept();
    }

    /* Copy stored media path ----------------------------------------------- */
    doc.querySelectorAll('[data-copy]').forEach(function (button) {
        button.addEventListener('click', function () {
            var text = button.getAttribute('data-copy') || '';
            var icon = button.querySelector('i');
            var done = function () {
                if (!icon) { return; }
                var previous = icon.className;
                icon.className = 'bi bi-check2';
                window.setTimeout(function () { icon.className = previous; }, 1400);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(done).catch(function () {});
            }
        });
    });
})();
