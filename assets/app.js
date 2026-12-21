// Source of assets/app.js. After editing, run: npm run build
'use strict';
const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));
const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const csrfToken = document.body.dataset.csrf ?? '';
const myRole = document.body.dataset.role;
function el(tag, className = '', text = '') {
    const node = document.createElement(tag);
    node.className = className;
    node.textContent = text;
    return node;
}
/** Restarts a CSS animation by re-adding its class. */
function replay(node, className) {
    node.classList.remove(className);
    void node.offsetWidth;
    node.classList.add(className);
}
/** A random item that differs from the previous one. */
function pick(list, last) {
    const rest = list.filter(item => item !== last);
    const pool = rest.length ? rest : list;
    return pool[Math.floor(Math.random() * pool.length)];
}
/** Small hearts or sparkles that float up from a point and remove themselves. */
function floatUp(x, y, count = 6, symbols = ['♥', '♡']) {
    if (calm)
        return;
    for (let i = 0; i < count; i++) {
        const bit = el('span', 'floaty', symbols[i % symbols.length]);
        bit.style.left = `${x + (Math.random() * 80 - 40)}px`;
        bit.style.top = `${y + (Math.random() * 20 - 10)}px`;
        bit.style.animationDelay = `${i * 0.07}s`;
        bit.addEventListener('animationend', () => bit.remove());
        document.body.append(bit);
    }
}
function floatFrom(node, count, symbols) {
    const box = node.getBoundingClientRect();
    floatUp(box.left + box.width / 2, box.top + box.height / 2, count, symbols);
}
async function post(fields) {
    const data = new FormData();
    data.append('csrf', csrfToken);
    Object.entries(fields).forEach(([key, value]) => data.append(key, value instanceof Blob ? value : String(value)));
    const response = await fetch('index.php', { method: 'POST', body: data });
    const result = (await response.json().catch(() => ({})));
    if (!response.ok || !result.ok)
        throw new Error(result.error || 'Something went wrong. Please try again.');
}
/* ---------- locked letters ---------- */
const lockedDialog = $('#locked-dialog');
if (lockedDialog) {
    $$('a[data-locked]').forEach(card => {
        card.addEventListener('click', event => {
            event.preventDefault();
            replay(card, 'wobble');
            $('[data-slot=title]', lockedDialog).textContent = card.dataset.title ?? '';
            $('[data-slot=message]', lockedDialog).textContent = card.dataset.locked ?? '';
            const test = $('[data-slot=test]', lockedDialog);
            if (test)
                test.href = `${card.href}&test=1`;
            setTimeout(() => lockedDialog.showModal(), 450);
        });
    });
}
/* ---------- forms ---------- */
$$('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', event => {
        if (!confirm(form.dataset.confirm))
            event.preventDefault();
    });
});
// Warn before leaving with unsaved writing, and prevent double submits.
let dirty = false;
$$('form[data-guard]').forEach(form => {
    form.addEventListener('input', () => { dirty = true; });
    form.addEventListener('submit', () => { dirty = false; });
});
window.addEventListener('beforeunload', event => { if (dirty)
    event.preventDefault(); });
$$('form[method=post]').forEach(form => {
    form.addEventListener('submit', event => {
        if (event.defaultPrevented)
            return;
        const button = event.submitter;
        if (button)
            setTimeout(() => { button.disabled = true; button.classList.add('busy'); }, 0);
    });
});
$$('[data-copy]').forEach(button => {
    button.addEventListener('click', async () => {
        const input = $(button.dataset.copy);
        input.select();
        try {
            await navigator.clipboard.writeText(input.value);
        }
        catch {
            document.execCommand('copy');
        } // plain http on a local network
        button.textContent = 'Copied ♡';
    });
});
const unlockMode = $('#unlock-mode');
if (unlockMode) {
    const field = $('#date-field');
    const sync = () => {
        field.hidden = unlockMode.value !== 'scheduled';
        $('input', field).required = !field.hidden;
    };
    unlockMode.addEventListener('change', sync);
    sync();
}
/* ---------- video ---------- */
$$('.player').forEach(player => {
    const video = $('video', player);
    const play = $('.play', player);
    play.addEventListener('click', () => { video.play().catch(() => { }); });
    video.addEventListener('play', () => player.classList.add('playing'));
    video.addEventListener('pause', () => player.classList.remove('playing'));
    video.addEventListener('error', () => {
        play.hidden = true;
        $('.video-error', player.parentElement).hidden = false;
    });
});
function captureFrame(file) {
    return new Promise(resolve => {
        const video = document.createElement('video');
        const src = URL.createObjectURL(file);
        const done = (blob) => { clearTimeout(timer); URL.revokeObjectURL(src); resolve(blob); };
        const timer = setTimeout(() => done(null), 8000);
        video.muted = true;
        video.playsInline = true;
        video.preload = 'auto';
        video.onerror = () => done(null);
        video.onloadeddata = () => { video.currentTime = Math.min(1, (video.duration || 2) / 2); };
        video.onseeked = () => {
            const canvas = document.createElement('canvas');
            const scale = Math.min(1, 960 / video.videoWidth);
            canvas.width = video.videoWidth * scale;
            canvas.height = video.videoHeight * scale;
            canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
            canvas.toBlob(done, 'image/jpeg', 0.82);
        };
        video.src = src;
    });
}
// Chunked upload, with a thumbnail captured from the video itself.
const videoForm = $('#video-form');
if (videoForm) {
    videoForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const file = $('#video-file').files?.[0];
        const progress = $('#progress');
        const note = $('#upload-status');
        const button = $('button', videoForm);
        if (!file)
            return;
        const limit = Number(videoForm.dataset.max);
        if (file.size > limit * 1024 * 1024) {
            note.textContent = `Videos can be up to ${limit} MB.`;
            return;
        }
        const uploadId = Array.from(crypto.getRandomValues(new Uint8Array(16)), b => b.toString(16).padStart(2, '0')).join('');
        const warn = (e) => e.preventDefault();
        button.disabled = true;
        progress.hidden = false;
        window.addEventListener('beforeunload', warn);
        try {
            const step = 4 * 1024 * 1024;
            for (let offset = 0; offset < file.size; offset += step) {
                note.textContent = 'Wrapping your video…';
                await post({ action: 'upload_chunk', upload_id: uploadId, offset, chunk: file.slice(offset, offset + step) });
                progress.value = Math.min(100, ((offset + step) / file.size) * 100);
            }
            const thumb = await captureFrame(file);
            const fields = { action: 'upload_finish', upload_id: uploadId };
            if (thumb)
                fields.thumb = thumb;
            await post(fields);
            window.removeEventListener('beforeunload', warn);
            location.reload();
        }
        catch (error) {
            window.removeEventListener('beforeunload', warn);
            note.textContent = error.message;
            button.disabled = false;
            progress.hidden = true;
        }
    });
}
// Catch oversized pictures before the server has to refuse them.
document.querySelectorAll('input[type=file][data-max]').forEach(input => {
    input.addEventListener('change', () => {
        const file = input.files?.[0];
        const limit = Number(input.dataset.max);
        if (file && file.size > limit * 1024 * 1024) {
            alert(`Please choose an image under ${limit} MB.`);
            input.value = '';
        }
    });
});
/* ---------- front door ---------- */
const doors = $('.doors');
if (doors) {
    doors.addEventListener('click', () => {
        document.body.classList.add('opened');
        doors.disabled = true;
        $('.door-hint').textContent = 'Surprise! ♡';
    });
}
/* ---------- home ---------- */
const mascot = $('.mascot');
if (mascot) {
    const bubble = $('.speech');
    const lines = ['hi, egma!', 'behave today, okay?', 'miss mo na naman ako?', "you're my favorite human!"];
    let timer = 0;
    mascot.addEventListener('click', () => {
        bubble.textContent = pick(lines, bubble.textContent);
        bubble.hidden = false;
        mascot.parentElement.classList.add('talking');
        replay(mascot, 'boing');
        floatFrom(mascot, 4, ['♥', '✦', '♡']);
        clearTimeout(timer);
        timer = window.setTimeout(() => { bubble.hidden = true; mascot.parentElement.classList.remove('talking'); }, 3500);
    });
    setInterval(() => {
        if (document.hidden)
            return;
        const box = mascot.getBoundingClientRect();
        floatUp(box.left + box.width * (0.15 + Math.random() * 0.7), box.top + box.height * 0.3, 1, [Math.random() < 0.5 ? '♡' : '✦']);
    }, 5000);
}
$$('a[data-fx]').forEach(card => {
    card.addEventListener('click', event => {
        if (calm || event.ctrlKey || event.metaKey || event.shiftKey)
            return;
        event.preventDefault();
        if (card.classList.contains('playing-fx'))
            return;
        card.classList.add('playing-fx');
        if (card.dataset.fx === 'hearts')
            floatFrom(card, 8);
        document.body.classList.add(`leaving-${card.dataset.fx}`);
        setTimeout(() => { location.href = card.href; }, 650);
    });
});
// Restore everything when coming back with the browser's Back button.
window.addEventListener('pageshow', () => {
    document.body.classList.remove('leaving-envelope', 'leaving-hearts', 'leaving-page');
    $$('.playing-fx').forEach(card => card.classList.remove('playing-fx'));
    $$('button.busy').forEach(button => { button.disabled = false; button.classList.remove('busy'); });
});
const surprise = $('#surprise');
if (surprise) {
    const messages = JSON.parse(surprise.dataset.messages ?? '[]');
    const card = $('#surprise-dialog');
    const text = $('.note-card p', card);
    surprise.addEventListener('click', () => {
        text.textContent = pick(messages, text.textContent);
        replay(surprise, 'wobble');
        setTimeout(() => card.showModal(), calm ? 0 : 450);
    });
}
const hug = $('#hug');
if (hug) {
    const note = $('.hug-message');
    let timer = 0;
    hug.addEventListener('click', () => {
        note.textContent = 'Sending you the biggest virtual hug!';
        replay(hug, 'boing');
        floatFrom(hug, 10);
        clearTimeout(timer);
        timer = window.setTimeout(() => { note.textContent = ''; }, 4000);
    });
}
/* ---------- "miss you": calendar and notifications ---------- */
function startMissYou(role) {
    const calendar = $('#miss-calendar');
    const today = calendar?.dataset.today ?? '';
    let month = today.slice(0, 7);
    let selected = today;
    let entries = [];
    let toast = null;
    let timer = 0;
    const sentence = (miss) => (miss.from_role === role ? 'You missed them' : 'Your person missed you');
    const time = (miss) => new Date(miss.created_at).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
    function drawDay() {
        const list = $('#miss-day');
        const [y, m, d] = selected.split('-').map(Number);
        const title = new Date(y, m - 1, d).toLocaleDateString('en-US', { month: 'long', day: 'numeric' });
        const found = entries.filter(miss => miss.day === selected);
        list.replaceChildren(el('h3', '', selected === today ? 'Today' : title));
        if (!found.length)
            list.append(el('p', 'soft', 'No little "miss you" here yet.'));
        found.forEach(miss => {
            const row = el('p', `miss-row from-${miss.from_role}`);
            row.append(el('strong', '', `♥ ${sentence(miss)}`), el('small', 'soft', ` · ${time(miss)}`));
            if (miss.note)
                row.append(el('span', 'hand', miss.note));
            list.append(row);
        });
    }
    function drawCalendar() {
        if (!calendar)
            return;
        const [y, m] = month.split('-').map(Number);
        const head = el('div', 'cal-head');
        const step = (by, label, name) => {
            const button = el('button', 'cal-nav', label);
            button.type = 'button';
            button.setAttribute('aria-label', name);
            button.addEventListener('click', () => {
                const next = new Date(y, m - 1 + by, 1);
                month = `${next.getFullYear()}-${String(next.getMonth() + 1).padStart(2, '0')}`;
                entries = [];
                drawCalendar();
                void refresh();
            });
            return button;
        };
        head.append(step(-1, '‹', 'Previous month'), el('strong', '', new Date(y, m - 1, 1).toLocaleDateString('en-US', { month: 'long', year: 'numeric' })), step(1, '›', 'Next month'));
        const grid = el('div', 'cal-grid');
        ['S', 'M', 'T', 'W', 'T', 'F', 'S'].forEach(d => grid.append(el('span', 'cal-week', d)));
        for (let i = 0; i < new Date(y, m - 1, 1).getDay(); i++)
            grid.append(el('span'));
        for (let d = 1; d <= new Date(y, m, 0).getDate(); d++) {
            const day = `${month}-${String(d).padStart(2, '0')}`;
            const found = entries.filter(miss => miss.day === day);
            const button = el('button', 'cal-day', String(d));
            button.type = 'button';
            if (day === today)
                button.classList.add('today');
            if (day === selected)
                button.classList.add('selected');
            const hearts = el('i');
            if (found.some(miss => miss.from_role === 'recipient'))
                hearts.append(el('b', 'from-recipient', '♥'));
            if (found.some(miss => miss.from_role === 'sender'))
                hearts.append(el('b', 'from-sender', '♥'));
            button.append(hearts);
            button.setAttribute('aria-label', `${day}, ${found.length} miss you`);
            button.addEventListener('click', () => { selected = day; drawCalendar(); });
            grid.append(button);
        }
        calendar.replaceChildren(head, grid);
        drawDay();
    }
    async function markSeen(upTo) {
        toast?.remove();
        toast = null;
        await post({ action: 'miss_seen', up_to: upTo }).catch(() => { });
        $('.miss-badge')?.remove();
    }
    function showToast(unseen) {
        const latest = unseen[unseen.length - 1];
        if (toast?.dataset.id === String(latest.id))
            return;
        toast?.remove();
        toast = el('div', 'toast');
        toast.dataset.id = String(latest.id);
        toast.setAttribute('role', 'alert');
        toast.append(el('strong', '', unseen.length > 1 ? `Your person misses you ×${unseen.length} ♡` : 'Your person misses you ♡'));
        if (latest.note)
            toast.append(el('span', 'hand', latest.note));
        const actions = el('div', 'toast-actions');
        if (!calendar) {
            const open = el('button', 'btn small', 'Open calendar');
            open.addEventListener('click', async () => { await markSeen(latest.id); location.href = 'index.php?p=misses'; });
            actions.append(open);
        }
        const okay = el('button', 'btn small ghost', 'Okay ♡');
        okay.addEventListener('click', () => { void markSeen(latest.id); });
        actions.append(okay);
        toast.append(actions);
        document.body.append(toast);
        floatFrom(toast, 8);
        void systemNotice(latest);
    }
    // A phone/computer notification, only where the browser allows it (HTTPS or localhost).
    async function systemNotice(miss) {
        if (!('Notification' in window) || Notification.permission !== 'granted')
            return;
        const key = `missNotified-${role}`;
        if (Number(localStorage.getItem(key)) >= miss.id)
            return;
        localStorage.setItem(key, String(miss.id));
        const worker = await navigator.serviceWorker?.register('sw.js').then(() => navigator.serviceWorker.ready).catch(() => null);
        await worker?.showNotification('Someone misses you ♡', { body: miss.note || 'Open your little world.', tag: 'miss-you' });
    }
    async function refresh() {
        const asked = month;
        const response = await fetch(`index.php?p=api-misses&month=${asked}`, { cache: 'no-store' }).catch(() => null);
        if (response?.status === 403) {
            clearInterval(timer);
            return;
        } // signed out
        if (!response?.ok || asked !== month)
            return;
        const data = (await response.json());
        entries = data.entries;
        drawCalendar();
        if (data.unseen.length)
            showToast(data.unseen);
    }
    const send = $('#miss-form');
    send?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const input = $('input', send);
        const button = $('button', send);
        const result = $('#miss-result');
        button.disabled = true;
        try {
            await post({ action: 'miss_send', note: input.value });
            input.value = '';
            result.textContent = 'Sent. They will see it in their little world. ♡';
            month = today.slice(0, 7);
            selected = today;
            replay(button, 'boing');
            floatFrom(button, 12);
            await refresh();
        }
        catch (error) {
            result.textContent = error.message;
        }
        button.disabled = false;
    });
    const allow = $('#allow-notifications');
    if (allow && 'Notification' in window && window.isSecureContext && Notification.permission === 'default') {
        allow.hidden = false;
        allow.addEventListener('click', async () => {
            await Notification.requestPermission();
            allow.hidden = true;
        });
    }
    drawCalendar();
    timer = window.setInterval(() => { void refresh(); }, 15000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden)
        void refresh(); });
    void refresh();
}
if (myRole && csrfToken)
    startMissYou(myRole);
