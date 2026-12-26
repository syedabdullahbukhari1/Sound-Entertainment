/* ==========================================================================
   SOUND — player.js
   Persistent audio preview player and the cinematic video preview modal.
   ========================================================================== */
(function () {
    'use strict';

    var doc = document;
    var player = doc.querySelector('[data-player]');
    if (!player) { return; }

    /* ----------------------------------------------------------------------
       Audio player
       ---------------------------------------------------------------------- */
    var audio = new Audio();
    audio.preload = 'metadata';

    var els = {
        seek: doc.querySelector('[data-player-seek]'),
        cover: doc.querySelector('[data-player-cover]'),
        title: doc.querySelector('[data-player-title]'),
        artist: doc.querySelector('[data-player-artist]'),
        album: doc.querySelector('[data-player-album]'),
        toggle: doc.querySelector('[data-player-toggle]'),
        prev: doc.querySelector('[data-player-prev]'),
        next: doc.querySelector('[data-player-next]'),
        current: doc.querySelector('[data-player-current]'),
        length: doc.querySelector('[data-player-length]'),
        mute: doc.querySelector('[data-player-mute]'),
        volume: doc.querySelector('[data-player-volume]'),
        close: doc.querySelector('[data-player-close]'),
        badge: doc.querySelector('.player__badge')
    };

    var state = {
        queue: [],
        index: -1,
        currentId: null,
        open: false
    };

    var storedVolume = parseFloat(window.localStorage.getItem('sound_volume'));
    if (isNaN(storedVolume) || storedVolume < 0 || storedVolume > 1) { storedVolume = 0.8; }
    audio.volume = storedVolume;
    if (els.volume) { els.volume.value = String(storedVolume); }

    function formatTime(seconds) {
        if (!isFinite(seconds) || seconds < 0) { return '0:00'; }
        var total = Math.floor(seconds);
        var minutes = Math.floor(total / 60);
        var secs = total % 60;
        return minutes + ':' + (secs < 10 ? '0' : '') + secs;
    }

    function parsePayload(value) {
        try {
            var parsed = JSON.parse(value);
            return parsed && typeof parsed === 'object' ? parsed : null;
        } catch (error) {
            return null;
        }
    }

    function collectQueue() {
        var seen = {};
        var items = [];
        Array.prototype.forEach.call(doc.querySelectorAll('.js-play-song[data-song]'), function (button) {
            var payload = parsePayload(button.getAttribute('data-song'));
            if (!payload || !payload.id) { return; }
            var key = String(payload.id);
            if (!seen[key]) {
                seen[key] = true;
                items.push(payload);
            }
            button.dataset.songId = key;
        });
        state.queue = items;
    }

    function syncButtons() {
        Array.prototype.forEach.call(doc.querySelectorAll('.js-play-song[data-song-id]'), function (button) {
            var active = String(button.dataset.songId) === String(state.currentId) && !audio.paused && !audio.ended;
            button.classList.toggle('is-playing', active);
            var icon = button.querySelector('i');
            if (icon) {
                icon.classList.toggle('bi-play-fill', !active);
                icon.classList.toggle('bi-pause-fill', active);
            }
            if (!button.dataset.playLabel) { button.dataset.playLabel = button.getAttribute('aria-label') || 'Play'; }
            button.setAttribute('aria-label', active ? button.dataset.playLabel.replace(/^Play/, 'Pause') : button.dataset.playLabel);
        });
    }

    function syncPlayButton() {
        if (!els.toggle) { return; }
        var playing = !audio.paused && !audio.ended;
        var icon = els.toggle.querySelector('i');
        if (icon) {
            icon.classList.toggle('bi-play-fill', !playing);
            icon.classList.toggle('bi-pause-fill', playing);
        }
        els.toggle.setAttribute('aria-label', playing ? 'Pause preview' : 'Play preview');
        player.dataset.state = playing ? 'playing' : 'paused';
        player.dataset.trackId = state.currentId === null ? '' : String(state.currentId);
    }

    function syncVolumeIcon() {
        if (!els.mute) { return; }
        var icon = els.mute.querySelector('i');
        var silent = audio.muted || audio.volume === 0;
        if (icon) {
            icon.classList.toggle('bi-volume-mute-fill', silent);
            icon.classList.toggle('bi-volume-up', !silent);
        }
        els.mute.setAttribute('aria-label', silent ? 'Unmute' : 'Mute');
    }

    function setBadge(text) {
        if (els.badge) { els.badge.textContent = text; }
    }

    function openPlayer() {
        if (state.open) { return; }
        state.open = true;
        player.classList.add('is-open');
        player.setAttribute('aria-hidden', 'false');
        doc.body.classList.add('has-player');
    }

    function loadTrack(index, autoplay) {
        if (index < 0 || index >= state.queue.length) { return; }
        var track = state.queue[index];
        state.index = index;
        state.currentId = track.id;
        openPlayer();

        if (els.title) { els.title.textContent = track.title || 'Untitled'; els.title.href = track.page || '#'; }
        if (els.artist) { els.artist.textContent = track.artist || '—'; }
        if (els.album) { els.album.textContent = track.album || 'SOUND'; }
        if (els.cover && track.cover) { els.cover.src = track.cover; }
        if (els.current) { els.current.textContent = '0:00'; }
        if (els.length) { els.length.textContent = '0:00'; }
        if (els.seek) { els.seek.value = '0'; els.seek.style.setProperty('--seek-progress', '0%'); }
        setBadge('Preview');

        if (!track.audio) {
            setBadge('Unavailable');
            if (els.title) { els.title.textContent = 'Preview unavailable'; }
            syncButtons();
            syncPlayButton();
            return;
        }

        audio.src = track.audio;
        audio.load();
        syncButtons();
        syncPlayButton();

        if (autoplay) {
            var promise = audio.play();
            if (promise && typeof promise.catch === 'function') {
                promise.catch(function () { syncButtons(); syncPlayButton(); });
            }
        }
    }

    function togglePlayback() {
        if (state.currentId === null) {
            collectQueue();
            if (state.queue.length) { loadTrack(0, true); }
            return;
        }
        if (audio.paused) {
            var promise = audio.play();
            if (promise && typeof promise.catch === 'function') {
                promise.catch(function () { syncButtons(); syncPlayButton(); });
            }
        } else {
            audio.pause();
        }
    }

    function step(direction) {
        if (!state.queue.length) { collectQueue(); }
        if (!state.queue.length) { return; }
        var next = state.index + direction;
        if (next < 0) { next = state.queue.length - 1; }
        if (next >= state.queue.length) { next = 0; }
        loadTrack(next, true);
    }

    collectQueue();

    Array.prototype.forEach.call(doc.querySelectorAll('.js-play-song[data-song]'), function (button) {
        button.addEventListener('click', function (event) {
            event.preventDefault();
            var payload = parsePayload(button.getAttribute('data-song'));
            if (!payload) { return; }
            collectQueue();
            var index = -1;
            for (var i = 0; i < state.queue.length; i++) {
                if (String(state.queue[i].id) === String(payload.id)) { index = i; break; }
            }
            if (index === -1) {
                state.queue.push(payload);
                index = state.queue.length - 1;
            }
            if (String(state.currentId) === String(payload.id)) {
                togglePlayback();
            } else {
                loadTrack(index, true);
            }
        });
    });

    if (els.toggle) { els.toggle.addEventListener('click', togglePlayback); }
    if (els.prev) { els.prev.addEventListener('click', function () { step(-1); }); }
    if (els.next) { els.next.addEventListener('click', function () { step(1); }); }

    if (els.seek) {
        els.seek.addEventListener('input', function () {
            if (!isFinite(audio.duration) || audio.duration <= 0) { return; }
            var time = (parseFloat(els.seek.value) / 100) * audio.duration;
            audio.currentTime = time;
            if (els.current) { els.current.textContent = formatTime(time); }
            els.seek.style.setProperty('--seek-progress', parseFloat(els.seek.value) + '%');
        });
    }

    if (els.volume) {
        els.volume.addEventListener('input', function () {
            var value = parseFloat(els.volume.value);
            if (isNaN(value)) { return; }
            audio.volume = value;
            audio.muted = false;
            try { window.localStorage.setItem('sound_volume', String(value)); } catch (error) {}
            syncVolumeIcon();
        });
    }
    if (els.mute) {
        els.mute.addEventListener('click', function () {
            audio.muted = !audio.muted;
            syncVolumeIcon();
        });
    }

    if (els.close) {
        els.close.addEventListener('click', function () {
            audio.pause();
            audio.removeAttribute('src');
            audio.load();
            state.index = -1;
            state.currentId = null;
            state.open = false;
            player.classList.remove('is-open');
            player.setAttribute('aria-hidden', 'true');
            doc.body.classList.remove('has-player');
            syncButtons();
            syncPlayButton();
        });
    }

    audio.addEventListener('play', function () { syncButtons(); syncPlayButton(); });
    audio.addEventListener('pause', function () { syncButtons(); syncPlayButton(); });
    audio.addEventListener('ended', function () {
        syncButtons();
        syncPlayButton();
        if (state.queue.length > 1) {
            step(1);
        } else {
            if (els.seek) { els.seek.value = '0'; els.seek.style.setProperty('--seek-progress', '0%'); }
            if (els.current) { els.current.textContent = '0:00'; }
        }
    });
    audio.addEventListener('loadedmetadata', function () {
        if (els.length) { els.length.textContent = formatTime(audio.duration); }
    });
    audio.addEventListener('timeupdate', function () {
        if (!isFinite(audio.duration) || audio.duration <= 0) { return; }
        var percent = Math.min(100, Math.max(0, (audio.currentTime / audio.duration) * 100));
        if (els.current) { els.current.textContent = formatTime(audio.currentTime); }
        if (els.seek) {
            els.seek.value = String(percent);
            els.seek.style.setProperty('--seek-progress', percent + '%');
        }
    });
    audio.addEventListener('error', function () {
        if (!audio.getAttribute('src')) { return; }
        setBadge('Unavailable');
        if (els.title) { els.title.textContent = 'Preview unavailable'; }
        syncButtons();
        syncPlayButton();
    });

    syncVolumeIcon();
    syncPlayButton();

    /* ----------------------------------------------------------------------
       Video preview modal
       ---------------------------------------------------------------------- */
    var videoButtons = doc.querySelectorAll('.js-play-video[data-video]');
    var modalEl = doc.getElementById('videoModal');
    if (!videoButtons.length || !modalEl) { return; }

    var modalVideo = modalEl.querySelector('[data-video-modal-player]');
    var modalTitle = modalEl.querySelector('[data-video-modal-title]');
    var modalMeta = modalEl.querySelector('[data-video-modal-meta]');
    var modalLink = modalEl.querySelector('[data-video-modal-link]');
    var modalFallback = modalEl.querySelector('[data-video-modal-fallback]');
    var modalInstance = window.bootstrap && window.bootstrap.Modal
        ? window.bootstrap.Modal.getOrCreateInstance(modalEl)
        : null;

    function showVideoFallback() {
        if (modalVideo) { modalVideo.hidden = true; }
        if (modalFallback) { modalFallback.hidden = false; }
    }

    function hideVideoFallback() {
        if (modalVideo) { modalVideo.hidden = false; }
        if (modalFallback) { modalFallback.hidden = true; }
    }

    Array.prototype.forEach.call(videoButtons, function (button) {
        button.addEventListener('click', function (event) {
            event.preventDefault();
            var payload = parsePayload(button.getAttribute('data-video'));
            if (!payload) { return; }

            if (!audio.paused) { audio.pause(); }

            if (modalTitle) { modalTitle.textContent = payload.title || 'Video preview'; }
            if (modalMeta) {
                modalMeta.textContent = [payload.artist, payload.year, payload.duration, 'Short preview'].filter(Boolean).join(' · ');
            }
            if (modalLink) { modalLink.href = payload.page || '#'; }

            if (modalVideo) {
                modalVideo.pause();
                modalVideo.removeAttribute('src');
                modalVideo.load();
                modalVideo.poster = payload.poster || '';
                if (payload.src) {
                    modalVideo.src = payload.src;
                    hideVideoFallback();
                } else {
                    showVideoFallback();
                }
            }

            if (modalInstance) {
                modalInstance.show();
            } else {
                modalEl.classList.add('show');
                modalEl.style.display = 'block';
            }
        });
    });

    if (modalVideo) {
        modalVideo.addEventListener('error', function () {
            if (modalVideo.getAttribute('src')) { showVideoFallback(); }
        });
    }

    modalEl.addEventListener('shown.bs.modal', function () {
        if (!modalVideo || !modalVideo.getAttribute('src')) { return; }
        var promise = modalVideo.play();
        if (promise && typeof promise.catch === 'function') {
            promise.catch(function () { /* User can press play with native controls. */ });
        }
    });

    modalEl.addEventListener('hidden.bs.modal', function () {
        if (modalVideo) {
            modalVideo.pause();
            modalVideo.removeAttribute('src');
            modalVideo.load();
        }
    });
})();
