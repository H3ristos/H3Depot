// Nmusic : lecteur, navigation sans rechargement, bibliothèque
(function () {
    var tracks = window.NMUSIC.tracks;
    var audio = new Audio();
    var state = { queue: [], index: 0, playing: false, position: 0, repeat: false, shuffle: false };
    var library = loadLibrary();

    var player = document.getElementById('player');
    var content = document.getElementById('content');
    var lineFill = document.getElementById('line-fill');

    // ---------- Utilitaires ----------
    function formatTime(seconds) {
        seconds = Math.floor(seconds);
        var s = seconds % 60;
        return Math.floor(seconds / 60) + ':' + (s < 10 ? '0' + s : s);
    }

    function findTrack(id) {
        for (var i = 0; i < tracks.length; i++) {
            if (tracks[i].id === id) { return tracks[i]; }
        }
        return null;
    }

    function tracksOfAlbum(albumId) {
        return tracks.filter(function (t) { return t.album_id === albumId; });
    }

    function toast(message) {
        var box = document.getElementById('toast');
        box.textContent = message;
        box.classList.add('show');
        setTimeout(function () { box.classList.remove('show'); }, 2200);
    }

    // ---------- Bibliothèque (stockée dans le navigateur) ----------
    function loadLibrary() {
        try { return JSON.parse(localStorage.getItem('nmusic_lib')) || []; } catch (e) { return []; }
    }

    function toggleFavorite(id) {
        var position = library.indexOf(id);
        if (position === -1) {
            library.push(id);
            toast('Ajouté à la bibliothèque');
        } else {
            library.splice(position, 1);
            toast('Retiré de la bibliothèque');
        }
        try { localStorage.setItem('nmusic_lib', JSON.stringify(library)); } catch (e) {}
        markFavorites();
    }

    function markFavorites() {
        document.querySelectorAll('[data-fav]').forEach(function (button) {
            button.classList.toggle('on', library.indexOf(button.getAttribute('data-fav')) !== -1);
        });
    }

    // ---------- Lecteur ----------
    function current() { return state.queue[state.index]; }

    function setQueue(list, index) {
        state.queue = list;
        state.index = index;
        state.position = 0;
        loadTrack();
        renderQueue();
    }

    function loadTrack() {
        var track = current();
        if (!track) { return; }
        if (track.src) { audio.src = track.src; } else { audio.removeAttribute('src'); }
        state.position = 0;
        var cover = document.getElementById('p-cover');
        cover.style.setProperty('--c1', track.c1);
        cover.style.setProperty('--c2', track.c2);
        cover.innerHTML = track.img ? '<img src="' + track.img + '" alt="">' : '';
        document.getElementById('p-title').textContent = track.title;
        document.getElementById('p-artist').textContent = track.artist;
        document.getElementById('time-total').textContent = formatTime(track.duration);
        document.documentElement.style.setProperty('--accent', track.c1);
        updateProgress();
        renderQueue();
    }

    function play() {
        if (!current()) { return; }
        state.playing = true;
        if (current().src) { audio.play().catch(function () {}); }
        player.classList.add('playing');
    }

    function pause() {
        state.playing = false;
        audio.pause();
        player.classList.remove('playing');
    }

    function nextIndex() {
        if (state.shuffle && state.queue.length > 1) {
            var n = state.index;
            while (n === state.index) { n = Math.floor(Math.random() * state.queue.length); }
            return n;
        }
        return (state.index + 1) % state.queue.length;
    }

    function next() {
        state.index = nextIndex();
        loadTrack();
        if (state.playing) { play(); }
    }

    function previous() {
        if (state.position > 3) {
            seek(0);
            return;
        }
        state.index = (state.index - 1 + state.queue.length) % state.queue.length;
        loadTrack();
        if (state.playing) { play(); }
    }

    function seek(ratio) {
        state.position = ratio * current().duration;
        if (current().src) { audio.currentTime = state.position; }
        updateProgress();
    }

    function trackEnded() {
        if (state.repeat) {
            seek(0);
            play();
        } else {
            next();
        }
    }

    function updateProgress() {
        var track = current();
        if (!track) { return; }
        var ratio = state.position / track.duration;
        document.getElementById('time-now').textContent = formatTime(state.position);
        lineFill.style.width = (ratio * 100) + '%';
    }

    // Horloge de lecture (sert aussi de simulation quand il n'y a pas de fichier audio)
    setInterval(function () {
        if (!state.playing || !current()) { return; }
        if (current().src) {
            state.position = audio.currentTime;
        } else {
            state.position += 0.25;
        }
        if (state.position >= current().duration) {
            trackEnded();
            return;
        }
        updateProgress();
    }, 250);

    audio.addEventListener('ended', trackEnded);

    function renderQueue() {
        var list = document.getElementById('queue-list');
        list.innerHTML = '';
        state.queue.forEach(function (track, i) {
            var item = document.createElement('li');
            item.className = (i === state.index) ? 'current' : '';
            item.setAttribute('data-queue-index', i);
            item.innerHTML = '<strong></strong><span>' + formatTime(track.duration) + '</span>';
            item.firstChild.textContent = track.title;
            list.appendChild(item);
        });
    }

    function playAlbum(albumId) {
        setQueue(tracksOfAlbum(albumId), 0);
        play();
    }

    function playTrack(trackId) {
        var track = findTrack(trackId);
        var list = tracksOfAlbum(track.album_id);
        var index = list.findIndex(function (t) { return t.id === trackId; });
        setQueue(list, index);
        play();
    }

    function chooseOutput() {
        if (navigator.mediaDevices && navigator.mediaDevices.selectAudioOutput) {
            navigator.mediaDevices.selectAudioOutput().then(function (device) {
                if (audio.setSinkId) { audio.setSinkId(device.deviceId); }
                toast('Sortie audio : ' + device.label);
            }).catch(function () {});
        } else {
            toast('Sélection de sortie non prise en charge par ce navigateur');
        }
    }

    // ---------- Navigation sans rechargement ----------
    function setActive(url) {
        var page = new URL(url, location.href).searchParams.get('page') || 'home';
        document.querySelectorAll('.nav-item').forEach(function (link) {
            link.classList.toggle('active', link.getAttribute('data-page') === page);
        });
    }

    function go(url, push) {
        var separator = url.indexOf('?') === -1 ? '?' : '&';
        fetch(url + separator + 'partial=1').then(function (response) {
            if (response.redirected) { location.href = url; }
            var title = response.headers.get('X-Page-Title');
            return response.text().then(function (html) { return { html: html, title: title }; });
        }).then(function (result) {
            content.innerHTML = result.html;
            if (result.title) { document.title = decodeURIComponent(result.title); }
            if (push) { history.pushState({}, '', url); }
            setActive(url);
            window.scrollTo(0, 0);
            markFavorites();
        }).catch(function () {
            location.href = url;
        });
    }

    window.addEventListener('popstate', function () { go(location.href, false); });

    // ---------- Événements ----------
    document.addEventListener('click', function (e) {
        var link = e.target.closest('a[data-nav]');
        if (link && !e.metaKey && !e.ctrlKey && !e.shiftKey) {
            e.preventDefault();
            go(link.getAttribute('href'), true);
            return;
        }
        var albumButton = e.target.closest('[data-play-album]');
        if (albumButton) { playAlbum(albumButton.getAttribute('data-play-album')); return; }
        var trackButton = e.target.closest('[data-play-track]');
        if (trackButton) { playTrack(trackButton.getAttribute('data-play-track')); return; }
        var favButton = e.target.closest('[data-fav]');
        if (favButton) { toggleFavorite(favButton.getAttribute('data-fav')); return; }
        if (e.target.closest('[data-output]')) { chooseOutput(); return; }
        var queueItem = e.target.closest('[data-queue-index]');
        if (queueItem) {
            state.index = parseInt(queueItem.getAttribute('data-queue-index'), 10);
            loadTrack();
            play();
        }
    });

    document.addEventListener('submit', function (e) {
        var form = e.target.closest('form[data-nav-form]');
        if (!form) { return; }
        e.preventDefault();
        var params = new URLSearchParams(new FormData(form));
        go(form.getAttribute('action') + '?' + params.toString(), true);
    });

    document.getElementById('btn-play').addEventListener('click', function () {
        if (state.playing) { pause(); } else { play(); }
    });
    document.getElementById('btn-next').addEventListener('click', next);
    document.getElementById('btn-prev').addEventListener('click', previous);
    document.getElementById('btn-repeat').addEventListener('click', function () {
        state.repeat = !state.repeat;
        this.classList.toggle('on', state.repeat);
    });
    document.getElementById('btn-shuffle').addEventListener('click', function () {
        state.shuffle = !state.shuffle;
        this.classList.toggle('on', state.shuffle);
    });
    document.getElementById('btn-queue').addEventListener('click', function () {
        document.getElementById('queue').classList.toggle('open');
    });
    document.getElementById('volume').addEventListener('input', function () {
        audio.volume = this.value / 100;
    });
    document.getElementById('line').addEventListener('click', function (e) {
        var box = this.getBoundingClientRect();
        seek((e.clientX - box.left) / box.width);
    });

    // Horloge de l'en-tête
    function updateClock() {
        var now = new Date();
        var h = now.getHours();
        var m = now.getMinutes();
        document.getElementById('clock').textContent = (h < 10 ? '0' : '') + h + ':' + (m < 10 ? '0' : '') + m;
    }
    setInterval(updateClock, 10000);

    // ---------- Démarrage ----------
    var start = findTrack(window.NMUSIC.start);
    var startList = tracksOfAlbum(start.album_id);
    setQueue(startList, startList.indexOf(start));
    markFavorites();
})();
