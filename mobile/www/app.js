/*
 * Travel with Coen: the app for on the road.
 *
 * The phone is leading. Everything is saved on the phone first (localStorage; photos in IndexedDB) and marked
 * "dirty"; when there is signal, photos are uploaded (POST /api/app/photos, resized here to max 2400 px, which
 * also drops the location data) and the dirty items go to POST /api/app/sync, which stores them as they are and
 * answers with its current state. Journey days are matched on their date, stories on their id (uuid).
 * Stories are edited as blocks (text, heading, photo; other parts are kept as they are): app/Support/StoryBlocks.php.
 * Server side: app/Http/Controllers/Api/AppController.php.
 */
const Cap = window.Capacitor;
const AppPlugin = Cap?.Plugins?.App;
const KEY = 'twc-app-v1';
const DEFAULT_SERVER = 'https://travelwithcoen.com';

// ---------- Icons (hand-drawn style line icons) ----------
const PATHS = {
    boot: '<path d="M6 3h5l.8 6.2 5.4 2.2c1.8.8 2.8 2.1 2.8 3.8V18H4V4.5Z"/><path d="M4 18v2h16v-2"/><path d="M7.5 7.5h3M7.8 11h3.4"/>',
    moon: '<path d="M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5Z"/>',
    flag: '<path d="M5 21V4"/><path d="M5 4.5c4-2 7 2 11 0l-1.5 4L16 12.5c-4 2-7-2-11 0"/>',
    sun: '<circle cx="12" cy="12" r="4"/><path d="M12 2.5v2M12 19.5v2M4.6 4.6 6 6M18 18l1.4 1.4M2.5 12h2M19.5 12h2M4.6 19.4 6 18M18 6l1.4-1.4"/>',
    pencil: '<path d="M4 20h4L19.5 8.5a2.1 2.1 0 0 0-4-4L4 16Z"/><path d="m14 6 4 4"/>',
    camera: '<path d="M4 8h3l2-3h6l2 3h3v11H4Z"/><circle cx="12" cy="13" r="3.5"/>',
    image: '<rect x="3.5" y="4.5" width="17" height="15" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="m4 18 5-5 3.5 3.5L15 14l5 4.5"/>',
    calendar: '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M9 3v4M15 3v4"/>',
    book: '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H19v15H6.5A2.5 2.5 0 0 0 4 20.5Z"/><path d="M4 20.5A2.5 2.5 0 0 0 6.5 23H19v-5"/><path d="M8.5 7.5h6"/>',
    sync: '<path d="M20 11A8 8 0 0 0 5.6 6.4L4 8"/><path d="M4 3.5V8h4.5"/><path d="M4 13a8 8 0 0 0 14.4 4.6L20 16"/><path d="M20 20.5V16h-4.5"/>',
    cloudOff: '<path d="m3 3 18 18"/><path d="M7.5 8.3A5.5 5.5 0 0 0 6.5 19H17"/><path d="M10.5 5.6A6 6 0 0 1 17.6 10 4 4 0 0 1 20.6 16.2"/>',
    check: '<path d="m5 12.5 4.5 4.5L19 7"/>',
    alert: '<path d="M12 4 2.5 20h19Z"/><path d="M12 10v4.5M12 17.5v.01"/>',
    plus: '<path d="M12 5v14M5 12h14"/>',
    back: '<path d="M15 5 8 12l7 7"/>',
    close: '<path d="M6 6l12 12M18 6 6 18"/>',
    trash: '<path d="M4 7h16M9.5 7V4.5h5V7M6 7l1 13h10l1-13"/>',
    up: '<path d="M12 19V5M6 11l6-6 6 6"/>',
    down: '<path d="M12 5v14M6 13l6 6 6-6"/>',
    text: '<path d="M5 6h14M5 11h14M5 16h9"/>',
    heading: '<path d="M6 4v16M17 4v16M6 12h11"/>',
    note: '<path d="M5 4h14v11l-5 5H5Z"/><path d="M14 20v-5h5M8.5 9h7M8.5 12.5h4"/>',
    pin: '<path d="M12 21s-7-6.4-7-11a7 7 0 0 1 14 0c0 4.6-7 11-7 11Z"/><circle cx="12" cy="10" r="2.5"/>',
    clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>',
    tent: '<path d="M3 20 12 4l9 16Z"/><path d="m9.5 20 2.5-5.5 2.5 5.5"/>',
    route: '<circle cx="6" cy="18" r="2.2"/><circle cx="18" cy="6" r="2.2"/><path d="M8.2 18H15a3 3 0 0 0 0-6H9a3 3 0 0 1 0-6h6.8"/>',
    globe: '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3.5 3 14.5 0 18M12 3c-3 3.5-3 14.5 0 18"/>',
    walker: '<circle cx="13.5" cy="4" r="2"/><path d="m9 21 2.5-6.5 3 2.5v4"/><path d="M7 11.5 10 8.5h3.5l2.5 3.5 2.5 1"/><path d="m10.5 8.5-1 6"/>',
    download: '<path d="M12 4v11M7 10.5l5 5 5-5M5 20h14"/>',
    wallet: '<path d="M4 7.5A2.5 2.5 0 0 1 6.5 5H18v3"/><path d="M4 7.5V18a2 2 0 0 0 2 2h14V8H6.5A2.5 2.5 0 0 1 4 7.5Z"/><circle cx="16" cy="14" r="1.3"/>',
    share: '<circle cx="18" cy="5.5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="18.5" r="2.5"/><path d="m8.2 10.8 7.6-4M8.2 13.2l7.6 4"/>',
    translate: '<path d="M4 5h9M8.5 3v2c0 4-2 7-4.5 8.5M6.5 9c1 2 3 3.5 5 4"/><path d="m12 21 4-9 4 9M13.4 18h5.2"/>',
    eye: '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/>',
};
const icon = (name, cls = '') => `<svg class="ico ${cls}" viewBox="0 0 24 24" aria-hidden="true">${PATHS[name]}</svg>`;

// ---------- Storage ----------
const blank = () => ({ server: DEFAULT_SERVER, token: null, name: null, days: {}, stories: {}, ref: { countries: [], overnight: [], day_types: [], current_country_id: null }, lastSync: null, update: null, editing: null, deletedDays: [], expenses: {}, deletedExpenses: [], budget: null, budgetDaily: null, translations: [], translationActions: [], wifiOnly: false, notes: {}, deletedNotes: [] });
let db;
try { db = { ...blank(), ...JSON.parse(localStorage.getItem(KEY) || '{}') }; } catch { db = blank(); }
// Stories from app 0.1 had a plain text body.
for (const s of Object.values(db.stories)) if (!s.blocks) { s.blocks = s.body ? [{ type: 'text', text: s.body }] : []; delete s.body; }
const save = () => localStorage.setItem(KEY, JSON.stringify(db));

// Photos wait in IndexedDB (they are too big for localStorage) until they are uploaded.
const idb = new Promise((resolve, reject) => {
    const request = indexedDB.open('twc-photos', 1);
    request.onupgradeneeded = () => request.result.createObjectStore('photos', { keyPath: 'uuid' });
    request.onsuccess = () => resolve(request.result);
    request.onerror = () => reject(request.error);
});
async function store(mode, fn) {
    const d = await idb;
    return new Promise((resolve, reject) => {
        const t = d.transaction('photos', mode);
        const request = fn(t.objectStore('photos'));
        t.oncomplete = () => resolve(request?.result);
        t.onerror = () => reject(t.error);
    });
}
const photos = new Map(); // uuid → { uuid, blob, for, date, uploaded, path, url, error }
const blobUrls = new Map();
const photoUrl = (id) => {
    if (!id || !photos.has(id)) return null;
    if (!blobUrls.has(id)) blobUrls.set(id, URL.createObjectURL(photos.get(id).blob));
    return blobUrls.get(id);
};
const putPhoto = (rec) => { photos.set(rec.uuid, rec); return store('readwrite', (s) => s.put(rec)); };
const dropPhoto = (id) => {
    photos.delete(id);
    if (blobUrls.has(id)) { URL.revokeObjectURL(blobUrls.get(id)); blobUrls.delete(id); }
    return store('readwrite', (s) => s.delete(id));
};

// ---------- Small helpers ----------
const $ = (sel, el = document) => el.querySelector(sel);
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const pad = (n) => String(n).padStart(2, '0');
const localDate = (d = new Date()) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
const localInput = (d = new Date()) => `${localDate(d)}T${pad(d.getHours())}:${pad(d.getMinutes())}`; // for <input type=datetime-local>
const time = (iso) => (iso ? new Date(iso).toLocaleTimeString('nl-NL', { hour: '2-digit', minute: '2-digit' }) : '');
const longDate = (date) => new Date(`${date}T12:00:00`).toLocaleDateString('nl-NL', { weekday: 'long', day: 'numeric', month: 'long' });
const shortDate = (date) => new Date(`${date}T12:00:00`).toLocaleDateString('nl-NL', { day: 'numeric', month: 'short' });
const duration = (ms) => { const m = Math.max(0, Math.round(ms / 60000)); return m < 60 ? `${m} min` : `${Math.floor(m / 60)} u ${pad(m % 60)}`; };
const uuid = () => (crypto.randomUUID ? crypto.randomUUID() : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => { const r = (Math.random() * 16) | 0; return (c === 'x' ? r : (r & 0x3) | 0x8).toString(16); }));
const country = (id) => db.ref.countries.find((c) => c.id === Number(id));
const label = (list, value) => db.ref[list].find((o) => o.value === value)?.label ?? value ?? '';
const stripTags = (html) => { const d = document.createElement('div'); d.innerHTML = html; return d.textContent.replace(/\s+/g, ' ').trim(); };
const clone = (o) => JSON.parse(JSON.stringify(o));

let toastTimer;
function toast(text) {
    document.querySelector('.toast')?.remove();
    const el = document.createElement('div');
    el.className = 'toast';
    el.textContent = text;
    document.body.append(el);
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.remove(), 2600);
}

/** Lets me pick photos (camera or gallery) and shrinks them to a JPEG of max 2400 px; drops EXIF/GPS on the way. */
function pickPhotos({ multiple = true, camera = false } = {}) {
    return new Promise((resolve) => {
        const input = document.createElement('input');
        input.type = 'file';
        input.accept = 'image/*';
        input.multiple = multiple && !camera;
        if (camera) input.capture = 'environment'; // opens the camera straight away
        input.onchange = async () => {
            const blobs = [];
            for (const file of input.files) {
                try { blobs.push(await shrink(file)); } catch { toast('Deze foto lukte niet'); }
            }
            resolve(blobs);
        };
        input.click();
    });
}
async function shrink(file) {
    const bitmap = await createImageBitmap(file); // follows the EXIF rotation
    const scale = Math.min(1, 2400 / Math.max(bitmap.width, bitmap.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(bitmap.width * scale);
    canvas.height = Math.round(bitmap.height * scale);
    canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    bitmap.close?.();
    return new Promise((resolve, reject) => canvas.toBlob((b) => (b ? resolve(b) : reject()), 'image/jpeg', 0.85));
}
async function addPhotos(blobs, extra) {
    const ids = [];
    for (const blob of blobs) {
        const id = uuid();
        await putPhoto({ uuid: id, blob, uploaded: false, createdAt: Date.now(), ...extra });
        ids.push(id);
    }
    return ids;
}

// ---------- Days ----------
const sortedDays = () => Object.values(db.days).sort((a, b) => a.date.localeCompare(b.date));
/** Day number by position (like the website): the earliest known day keeps its server number, the rest count on. */
function dayNumber(date) {
    const days = sortedDays();
    const base = days[0]?.number ?? 1;
    return base + days.findIndex((d) => d.date === date);
}
const openDays = () => sortedDays().filter((d) => d.started_at && !d.ended_at);
const lastDay = () => sortedDays().filter((d) => d.date <= localDate()).pop();
const dayPhotos = (date) => [
    ...(db.days[date]?.photos ?? []).map((p) => ({ url: p.url, waiting: false })),
    ...[...photos.values()].filter((p) => p.for === 'day' && p.date === date).map((p) => ({ url: photoUrl(p.uuid), waiting: true })),
];

function putDay(day) {
    db.deletedDays = db.deletedDays.filter((d) => d !== day.date);
    db.days[day.date] = { ...db.days[day.date], ...day, dirty: true, error: null, rev: (db.days[day.date]?.rev ?? 0) + 1 };
    save();
    render();
    sync();
}

// ---------- Stories ----------
const storyPhotoIds = (s) => [s.cover?.photo, ...(s.blocks ?? []).map((b) => b.photo)].filter(Boolean);
const storyReady = (s) => storyPhotoIds(s).every((id) => photos.get(id)?.uploaded);
const coverUrl = (s) => s.cover?.url ?? photoUrl(s.cover?.photo) ?? (s.blocks ?? []).map((b) => b.url ?? photoUrl(b.photo)).find(Boolean);
const newStory = () => ({ local: true, uuid: uuid(), title: '', excerpt: '', type: 'diary', date: db.days[localDate()] ? localDate() : null, published: false, cover: null, blocks: [{ type: 'text', text: '' }] });

function putStory(story) {
    const old = db.stories[story.uuid];
    db.stories[story.uuid] = { ...old, ...story, dirty: true, error: null, rev: (old?.rev ?? 0) + 1, updated_at: new Date().toISOString() };
    save();
    sync();
}

const pending = () => [...Object.values(db.days), ...Object.values(db.stories), ...Object.values(db.expenses), ...Object.values(db.notes)].filter((x) => x.dirty);
const waitingCount = () => pending().length + waitingPhotos().length + db.deletedDays.length + db.deletedExpenses.length + db.deletedNotes.length + db.translationActions.length + (db.budgetDaily?.dirty ? 1 : 0);
/** Photos wait while on mobile data when "Foto's alleen via wifi" is on (type is unknown on some phones: then they go). */
const photosAllowed = () => !(db.wifiOnly && navigator.connection?.type === 'cellular');
const eur = (n) => Number(n || 0).toLocaleString('nl-NL', { style: 'currency', currency: 'EUR' });
const waitingPhotos = () => [...photos.values()].filter((p) => !p.uploaded && !p.error);

// ---------- Server ----------
let syncing = false;
let syncError = null;

async function api(path, options = {}) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), options.body instanceof FormData ? 120000 : 25000);
    try {
        const response = await fetch(db.server.replace(/\/$/, '') + path, {
            ...options,
            signal: controller.signal,
            headers: { Accept: 'application/json', ...(options.body instanceof FormData ? {} : { 'Content-Type': 'application/json' }), ...(db.token ? { Authorization: `Bearer ${db.token}` } : {}), ...options.headers },
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) throw Object.assign(new Error(data.message || `Fout ${response.status}`), { status: response.status });
        return data;
    } finally {
        clearTimeout(timer);
    }
}

/** Takes the server state; items changed on the phone in the meantime stay as they are on the phone. */
function applyState(state) {
    db.ref = { countries: state.countries, overnight: state.overnight, day_types: state.day_types, current_country_id: state.current_country_id };
    for (const day of state.days) {
        if (!db.days[day.date]?.dirty) db.days[day.date] = { ...day, dirty: false, rev: 0 };
        else Object.assign(db.days[day.date], { number: day.number, photos: day.photos });
    }
    // Days removed in the CMS disappear here too (unless changed on the phone since: the phone is leading).
    const known = new Set(state.day_dates ?? state.days.map((d) => d.date));
    for (const date of Object.keys(db.days)) if (!known.has(date) && !db.days[date].dirty) delete db.days[date];
    db.budget = state.budget ?? null;
    db.visitors = state.visitors ?? null;
    if (!db.budgetDaily?.dirty) db.budgetDaily = { value: state.budget?.daily ?? null };
    db.translations = (state.translations ?? []).filter((t) => !db.translationActions.some((a) => a.id === t.id));
    for (const id of Object.keys(db.expenses)) if (!db.expenses[id].dirty) delete db.expenses[id];
    db.ref.event_types = state.event_types ?? [];
    const noteIds = new Set(state.note_uuids ?? []);
    for (const id of Object.keys(db.notes)) if (!db.notes[id].dirty && !noteIds.has(id)) delete db.notes[id];
    for (const n of state.notes ?? []) if (!db.notes[n.uuid]?.dirty && !db.deletedNotes.includes(n.uuid)) db.notes[n.uuid] = { ...n, dirty: false };
    const serverStories = new Set(state.stories.map((s) => s.uuid));
    for (const story of state.stories) {
        if (!db.stories[story.uuid]?.dirty) db.stories[story.uuid] = { ...story, dirty: false, rev: 0 };
    }
    for (const id of Object.keys(db.stories)) if (!serverStories.has(id) && !db.stories[id].dirty) delete db.stories[id];
}

async function uploadPhoto(rec) {
    const form = new FormData();
    form.append('uuid', rec.uuid);
    form.append('for', rec.for);
    if (rec.date) form.append('date', rec.date);
    if (rec.caption) form.append('caption', rec.caption);
    form.append('photo', rec.blob, `${rec.uuid}.jpg`);
    try {
        const result = await api('/api/app/photos', { method: 'POST', body: form });
        await putPhoto({ ...rec, uploaded: true, path: result.path, url: result.url });
        return result;
    } catch (e) {
        if (e.status === 422) await putPhoto({ ...rec, error: e.message }); // this photo itself is wrong; the rest goes on
        else throw e;
    }
}

async function sync({ manual = false } = {}) {
    if (!db.token || syncing) return;
    syncing = true;
    renderSync();
    try {
        // 1. Photos of stories first: a story only goes once all its photos are on the server.
        for (const rec of photosAllowed() ? waitingPhotos().filter((p) => p.for === 'story') : []) await uploadPhoto(rec);

        const days = Object.values(db.days).filter((d) => d.dirty && !d.error);
        const stories = Object.values(db.stories).filter((s) => s.dirty && !s.error && storyReady(s));
        const expenses = Object.values(db.expenses).filter((e) => e.dirty && !e.error);
        const notes = Object.values(db.notes).filter((n) => n.dirty && !n.error);
        const extra = { notes: notes.map(({ uuid: id, occurred_at, type, title, description, latitude, longitude }) => ({ uuid: id, occurred_at, type, title, description, latitude, longitude })), deleted_notes: [...db.deletedNotes], deleted_days: [...db.deletedDays], deleted_expenses: [...db.deletedExpenses], translations: [...db.translationActions], expenses: expenses.map(({ uuid: id, date, amount, note }) => ({ uuid: id, date, amount, note })) };
        if (db.budgetDaily?.dirty) extra.budget_daily = db.budgetDaily.value;
        const sent = new Map([...days.map((d) => [`day:${d.date}`, d.rev]), ...stories.map((s) => [`story:${s.uuid}`, s.rev])]);
        const result = await api('/api/app/sync', {
            method: 'POST',
            body: JSON.stringify({
                days: days.map(({ date, type, started_at, ended_at, start_location, end_location, country_id, overnight, distance_km, notes }) => ({ date, type, started_at, ended_at, start_location, end_location, country_id, overnight, distance_km, notes })),
                stories: stories.map(({ uuid: id, title, excerpt, type, date, published, cover, blocks }) => ({
                    uuid: id, title, excerpt, type, date, published,
                    cover: cover ? (cover.photo ? { photo: cover.photo } : { path: cover.path }) : null,
                    blocks,
                })),
                ...extra,
            }),
        });
        // Saved, unless changed again on the phone while the request was underway.
        for (const date of result.saved.days) if (db.days[date]?.rev === sent.get(`day:${date}`)) db.days[date].dirty = false;
        for (const id of result.saved.stories) { if (db.stories[id]) db.stories[id].local = false; if (db.stories[id]?.rev === sent.get(`story:${id}`)) db.stories[id].dirty = false; }
        for (const id of result.saved.expenses ?? []) if (db.expenses[id]) db.expenses[id].dirty = false;
        for (const n of notes) if ((result.saved.notes ?? []).includes(n.uuid) && db.notes[n.uuid]?.rev === n.rev) db.notes[n.uuid].dirty = false;
        db.deletedNotes = db.deletedNotes.filter((id) => !extra.deleted_notes.includes(id));
        db.deletedDays = db.deletedDays.filter((d) => !extra.deleted_days.includes(d));
        db.deletedExpenses = db.deletedExpenses.filter((id) => !extra.deleted_expenses.includes(id));
        db.translationActions = db.translationActions.filter((a) => !extra.translations.includes(a));
        if ('budget_daily' in extra && db.budgetDaily?.value === extra.budget_daily) db.budgetDaily.dirty = false;
        for (const r of result.rejected) {
            const item = r.kind === 'day' ? db.days[r.key] : r.kind === 'expense' ? db.expenses[r.key] : r.kind === 'note' ? db.notes[r.key] : db.stories[r.key];
            if (item) item.error = Object.values(r.errors).flat().join(' ');
        }
        applyState(result.state);

        // 2. Photos of a day after the day itself is on the server, so they are linked to it.
        for (const rec of photosAllowed() ? waitingPhotos().filter((p) => p.for === 'day' && db.days[p.date] && !db.days[p.date].dirty) : []) {
            const done = await uploadPhoto(rec);
            if (done) (db.days[rec.date].photos ??= []).push({ path: done.path, url: done.url });
        }
        // 3. Uploaded photos that nothing on the phone needs any more.
        const needed = new Set(Object.values(db.stories).filter((s) => s.dirty).flatMap(storyPhotoIds));
        if (db.editing) storyPhotoIds(db.editing.story).forEach((id) => needed.add(id));
        for (const rec of [...photos.values()]) if (rec.uploaded && !needed.has(rec.uuid)) await dropPhoto(rec.uuid);

        db.lastSync = new Date().toISOString();
        syncError = null;
        save();
        if (manual) toast('Alles is bijgewerkt');
    } catch (e) {
        if (e.status === 401) {
            db.token = null;
            save();
            toast('Opnieuw inloggen nodig; je werk blijft bewaard');
        }
        syncError = e.status ? e.message : 'Geen verbinding'; // no HTTP status = no network
        if (manual) toast(syncError);
    } finally {
        syncing = false;
        render();
    }
}

/** Is there a newer app version? Then a banner with a download link (installs over the current app). */
async function checkUpdate() {
    if (!AppPlugin) return;
    try {
        const [info, latest] = await Promise.all([AppPlugin.getInfo(), api('/api/app/version')]);
        db.update = latest.url && Number(latest.code) > Number(info.build) ? latest : null;
        db.appVersion = info.version;
        save();
        render();
    } catch { /* offline: try again later */ }
}

// ---------- Rendering ----------
let tab = 'today';
let sheet = null; // { kind, date } when a form is open

function render() {
    const app = $('#app');
    if (!db.token) {
        app.innerHTML = loginView();
        bindLogin();
        return;
    }
    // An open form is not redrawn (a sync finishing would wipe what I am typing); only the sync state changes.
    if (sheet && $('.sheet') && !db.editing) { renderSync(); return; }
    if (db.editing) {
        // Redrawing the editor while typing would close the keyboard: only when it is not open yet.
        if (!$('.editor')) redrawEditor();
        return;
    }
    const [kicker, title, where] = header();
    app.innerHTML = `
        <header class="top">
            <span class="kicker">${kicker}</span>
            <h1>${title}</h1>
            <div class="where">${where}</div>
            <button class="sync" data-sync></button>
        </header>
        <div class="sync-line" data-sync-line></div>
        <main>
            ${db.update ? `<div class="update">${icon('download')}<p><strong>Versie ${esc(db.update.version)}</strong> staat klaar.${db.update.notes ? ` ${esc(db.update.notes)}` : ''}</p><a class="btn small" href="${esc(db.update.url)}">Bijwerken</a></div>` : ''}
            ${tab === 'today' ? todayView() : tab === 'days' ? daysView() : tab === 'budget' ? budgetView() : storiesView()}
        </main>
        <nav class="tabs">
            ${[['today', 'sun', 'Vandaag'], ['days', 'calendar', 'Dagen'], ['stories', 'book', 'Verhalen'], ['budget', 'wallet', 'Budget']].map(([id, ico, text]) => `<button data-tab="${id}" ${tab === id ? 'aria-current="page"' : ''}>${icon(ico)}${text}</button>`).join('')}
        </nav>
        ${sheet ? `<div class="backdrop" data-close></div>${sheetView()}` : ''}`;
    renderSync();
    if (sheet) growAll();
}
const redrawEditor = () => { $('#app').innerHTML = editorView(); growAll(); };

const greeting = () => { const h = new Date().getHours(); return h < 6 ? 'goedenacht' : h < 12 ? 'goedemorgen' : h < 18 ? 'goedemiddag' : 'goedenavond'; };
// Text areas grow with their text (no scrolling inside a small box on a phone).
const grow = (el) => { el.style.height = 'auto'; el.style.height = `${el.scrollHeight + 4}px`; };
const growAll = () => document.querySelectorAll('textarea').forEach(grow);

function header() {
    const today = db.days[localDate()];
    const c = country(today?.country_id ?? defaultCountry());
    const where = `${esc(longDate(localDate()))}${c ? ` · ${esc(c.flag)} ${esc(c.name)}` : ''}`;
    if (tab === 'days') return ['mijn reis', 'Reisdagen', `${sortedDays().length} dagen op de teller`];
    if (tab === 'budget') return ['alleen voor mij', 'Budget', 'Niet zichtbaar op de website'];
    if (tab === 'stories') return ['het dagboek', 'Verhalen', 'Schrijven kan altijd, versturen gaat vanzelf'];
    if (!today) return [openDays().length ? 'nog open' : greeting(), 'Vandaag', where];
    const n = `dag ${dayNumber(today.date)}`;
    if (today.type === 'rest') return [n, 'Rustdag', where];
    if (today.started_at && !today.ended_at) return [n, 'Onderweg', where];
    return [n, today.ended_at ? 'Aangekomen' : 'Vandaag', where];
}

function renderSync() {
    const el = $('[data-sync]');
    if (!el) return;
    const waiting = waitingCount();
    const errors = pending().filter((x) => x.error).length + [...photos.values()].filter((p) => p.error).length;
    el.className = `sync${syncing ? ' busy' : errors ? ' error' : waiting ? ' pending' : ''}`;
    el.innerHTML = syncing ? `${icon('sync')} Bezig`
        : errors ? `${icon('alert')} ${errors} geweigerd`
        : waiting ? `${icon(syncError ? 'cloudOff' : 'sync')} ${waiting} wacht${waiting === 1 ? '' : 'en'}`
        : `${icon('check')} ${db.lastSync ? time(db.lastSync) : 'Bijgewerkt'}`;
    const line = $('[data-sync-line]');
    if (line) line.innerHTML = errors ? `<div class="err">${icon('alert')}<span>Iets is geweigerd<small>Tik op het rood gemarkeerde item om het te herstellen.</small></span></div>`
        : waiting && syncError ? `<div>${icon('cloudOff')}<span>Geen signaal<small>${waiting} wijziging${waiting === 1 ? '' : 'en'} veilig op je telefoon; gaat vanzelf mee bij bereik.</small></span></div>` : '';
}

function stamp(item) {
    if (item.error) return `<span class="stamp err">${icon('alert')} Geweigerd</span>`;
    if (item.dirty) return `<span class="stamp wait">${icon('cloudOff')} Wacht</span>`;
    return '';
}

const photoStrip = (date) => `
    <div class="photos">
        ${dayPhotos(date).map((p) => `<div class="polaroid"><img src="${esc(p.url)}" alt="" loading="lazy">${p.waiting ? `<span class="wait">${icon('cloudOff')}</span>` : ''}</div>`).join('')}
        <button type="button" class="add-photo" data-day-photo="${date}" data-camera>${icon('camera')}Camera</button>
        <button type="button" class="add-photo" data-day-photo="${date}">${icon('image')}Galerij</button>
    </div>`;

function todayView() {
    const today = db.days[localDate()];
    const parts = openDays().filter((d) => d.date !== localDate()).map((d) => `
        <div class="card warn">
            <h2>Dag ${dayNumber(d.date)} staat nog open</h2>
            <p class="muted">${esc(longDate(d.date))}, vertrokken om ${time(d.started_at)}${d.start_location ? ` uit ${esc(d.start_location)}` : ''}</p>
            <div class="actions"><button class="btn end" data-open="end" data-date="${d.date}">${icon('flag')} Deze dag eindigen</button></div>
        </div>`);

    if (!today) {
        parts.push(`<div class="card"><span class="tape"></span>
            <div class="state"><span class="badge-ico">${icon('sun')}</span><div><h2>Klaar voor vertrek?</h2><p class="muted" style="margin:2px 0 0">Werkt ook zonder signaal.</p></div></div>
            <div class="actions">
                <button class="btn big go" data-open="start">${icon('boot')} Reisdag starten</button>
                <button class="btn light" data-open="rest">${icon('moon')} Vandaag is een rustdag</button>
            </div></div>`);
    } else if (today.type === 'rest') {
        parts.push(`<div class="card">
            <div class="state"><span class="badge-ico">${icon('moon')}</span><div><h2>Rustdag ${stamp(today)}</h2><p class="muted" style="margin:2px 0 0">${today.overnight ? esc(label('overnight', today.overnight)) : 'Benen omhoog.'}</p></div></div>
            ${photoStrip(today.date)}
            <div class="actions"><button class="btn ghost" data-open="edit" data-date="${today.date}">${icon('pencil')} Aanpassen</button></div></div>`);
    } else if (today.started_at && !today.ended_at) {
        parts.push(`<div class="card">
            <div class="state walking"><span class="badge-ico">${icon('boot')}</span><div><h2>${duration(Date.now() - new Date(today.started_at))} onderweg ${stamp(today)}</h2><p class="muted" style="margin:2px 0 0">Vertrokken om ${time(today.started_at)}${today.start_location ? ` uit ${esc(today.start_location)}` : ''}</p></div></div>
            ${photoStrip(today.date)}
            <div class="actions">
                <button class="btn big end" data-open="end" data-date="${today.date}">${icon('flag')} Aangekomen</button>
                <button class="btn ghost" data-open="edit" data-date="${today.date}">${icon('clock')} Vertrektijd of plaats aanpassen</button>
            </div></div>`);
    } else {
        parts.push(`<div class="card">
            <div class="state"><span class="badge-ico">${icon('check')}</span><div><h2>Dag ${dayNumber(today.date)} zit erop ${stamp(today)}</h2></div></div>
            <div class="route">${icon('pin')} ${esc(today.start_location || '?')}<span class="dash"></span>${esc(today.end_location || '?')} ${icon('flag')}</div>
            <div class="facts">
                ${today.distance_km ? `<span>${icon('route')} ${today.distance_km} km</span>` : ''}
                ${today.started_at && today.ended_at ? `<span>${icon('clock')} ${time(today.started_at)}–${time(today.ended_at)}</span>` : ''}
                ${today.overnight ? `<span>${icon('tent')} ${esc(label('overnight', today.overnight))}</span>` : ''}
            </div>
            ${photoStrip(today.date)}
            <div class="actions"><button class="btn ghost" data-open="edit" data-date="${today.date}">${icon('pencil')} Aanpassen</button></div></div>`);
    }

    const drafts = Object.values(db.stories).filter((s) => !s.published).sort((a, b) => (b.updated_at ?? '').localeCompare(a.updated_at ?? '')).slice(0, 2);
    parts.push(`<div class="card">
        <div class="state"><span class="badge-ico">${icon('pencil')}</span><div><h2>Iets opschrijven?</h2><p class="muted" style="margin:2px 0 0">Tekst en foto's, ook zonder signaal.</p></div></div>
        ${drafts.length ? `<ul class="list" style="margin-top:8px">${drafts.map(storyRow).join('')}</ul>` : ''}
        <div class="actions"><button class="btn light" data-story="new">${icon('plus')} Nieuw verhaal</button></div></div>`);
    parts.push(notesCard(3));
    // Minimal visitor numbers (own counter, all visitors; details are in Google Analytics).
    if (db.visitors) parts.unshift(`<div class="visitors">${[["vandaag", db.visitors.today], ["in 7 dagen", db.visitors.week]].map(([l, n]) => `<div class="card">${icon("eye")}<strong>${n.visits ?? n}</strong><span>bezoekers ${l}</span>${n.views !== undefined ? `<small>${n.views} paginaweergaven</small>` : ""}</div>`).join("")}</div><p class="visitors-note">Bezoekers = verschillende bezoekers per dag (eigen teller, zonder Google)</p>`);
    return parts.join('');
}

const sortedNotes = () => Object.values(db.notes).sort((a, b) => b.occurred_at.localeCompare(a.occurred_at));
const noteRow = (n) => `<li class="row" data-open="note" data-note="${n.uuid}"><div class="main"><div class="title">${esc(n.title)}</div><div class="meta">${esc(shortDate(localDate(new Date(n.occurred_at))))} ${time(n.occurred_at)}${n.latitude ? ' · 📍' : ''}${n.description ? ` · ${esc(n.description.slice(0, 60))}` : ''}</div></div>${stamp(n)}</li>`;
const notesCard = (limit) => {
    const notes = sortedNotes().slice(0, limit);
    return `<div class="card">
        <div class="state"><span class="badge-ico">${icon('note')}</span><div><h2>Snelle notitie</h2><p class="muted" style="margin:2px 0 0">Privé: alleen jij ziet ze. Met je plek, ook zonder signaal.</p></div></div>
        ${notes.length ? `<ul class="list" style="margin-top:8px">${notes.map(noteRow).join('')}</ul>` : ''}
        <div class="actions"><button class="btn light" data-open="note">${icon('plus')} Notitie maken</button></div></div>`;
};

const storyRow = (s) => `<li class="row" data-story="${s.uuid}"><div class="main"><div class="title">${esc(s.title || 'Zonder titel')}</div><div class="meta">Concept${s.date && db.days[s.date] ? ` · dag ${dayNumber(s.date)}` : ''}</div></div>${stamp(s) || icon('pencil')}</li>`;

function daysView() {
    const days = sortedDays().reverse();
    if (!days.length) return `<div class="card empty">${icon('calendar')}<span class="hand">Nog geen reisdagen</span></div>${notesCard(100)}`;
    return `<div class="card"><ul class="list">${days.map((d) => {
        const n = (d.photos?.length ?? 0) + [...photos.values()].filter((p) => p.for === 'day' && p.date === d.date).length;
        const what = d.type === 'rest' ? 'Rustdag' : d.type === 'transport' ? 'Transport' : `${esc(d.start_location || '?')} → ${esc(d.end_location || (d.ended_at ? '?' : 'onderweg'))}${d.distance_km ? ` · ${d.distance_km} km` : ''}`;
        return `<li class="row" data-open="edit" data-date="${d.date}">
            <span class="daynr ${d.type === 'rest' ? 'rest' : ''}">${dayNumber(d.date)}</span>
            <div class="main"><div class="title">${esc(longDate(d.date))}</div><div class="meta">${what}${n ? ` · ${n} foto${n === 1 ? '' : "'s"}` : ''}</div></div>
            ${stamp(d)}
        </li>`;
    }).join('')}</ul></div>
        <button class="btn ghost" data-open="day-new">${icon('plus')} Een dag toevoegen die ik vergat</button>
        ${notesCard(100)}
        ${settingsCard()}`;
}

function storiesView() {
    const stories = Object.values(db.stories).sort((a, b) => (b.updated_at ?? '').localeCompare(a.updated_at ?? ''));
    const tr = db.translations.length ? `<button class="update" data-open="translations">${icon('translate')}<p><strong>${db.translations.length} vertaling${db.translations.length === 1 ? '' : 'en'}</strong> wacht${db.translations.length === 1 ? '' : 'en'} op je controle</p>${icon('back', 'flip')}</button>` : '';
    return `${tr}<button class="btn big go" data-story="new">${icon('pencil')} Nieuw verhaal</button>
        ${stories.length ? `<div class="stories">${stories.map((s) => {
            const cover = coverUrl(s);
            const when = s.type === 'preparation' ? 'Voorbereiding' : s.date && db.days[s.date] ? `Dag ${dayNumber(s.date)} · ${shortDate(s.date)}` : 'Dagboek';
            return `<div class="story-card" data-story="${s.uuid}">
                <div class="thumb" ${cover ? `style="background-image:url('${esc(cover)}')"` : ''}>${cover ? '' : icon('image')}</div>
                <div class="main"><div class="title">${esc(s.title || 'Zonder titel')}</div><div class="meta">${when}</div>
                ${stamp(s) || (s.published ? `<span class="stamp online">${icon('globe')} Online</span>` : `<span class="stamp draft">${icon('pencil')} Concept</span>`)}</div>
            </div>`;
        }).join('')}</div>` : `<div class="card empty">${icon('book')}<span class="hand">Nog niets geschreven</span></div>`}`;
}

const countryOptions = (selected) => `<option value="">—</option>${db.ref.countries.map((c) => `<option value="${c.id}" ${Number(selected) === c.id ? 'selected' : ''}>${esc(c.flag)} ${esc(c.name)}</option>`).join('')}`;
const overnightOptions = (selected) => `<option value="">—</option>${db.ref.overnight.map((o) => `<option value="${o.value}" ${selected === o.value ? 'selected' : ''}>${esc(o.label)}</option>`).join('')}`;
const field = (lbl, html, hint = '') => `<label class="field">${lbl}${hint ? `<small>${hint}</small>` : ''}${html}</label>`;
const defaultCountry = () => lastDay()?.country_id ?? db.ref.current_country_id;
const sheetHead = (title) => `<header><h2>${title}</h2><button type="button" class="icon-btn" data-close aria-label="Sluiten">${icon('close')}</button></header>`;
const errorBox = (item) => (item?.error ? `<div class="error">${icon('alert')} De website weigerde dit: ${esc(item.error)}</div>` : '');

function sheetView() {
    const s = sheet;
    const day = s.date ? db.days[s.date] : null;

    if (s.kind === 'start') {
        return `<form class="sheet" data-form="start">${sheetHead('Op pad')}
            ${field('Vertrokken om', `<input type="datetime-local" name="started_at" value="${localInput()}" required>`, 'Later gestart door slecht bereik? Zet de tijd terug.')}
            ${field('Vertrekplaats', `<input name="start_location" value="${esc(lastDay()?.end_location ?? '')}" maxlength="150" placeholder="bijv. Lisse">`)}
            ${field('Land', `<select name="country_id">${countryOptions(defaultCountry())}</select>`)}
            <button class="btn big go">${icon('boot')} Starten</button></form>`;
    }
    if (s.kind === 'end') {
        return `<form class="sheet" data-form="end">${sheetHead(`Dag ${dayNumber(day.date)} eindigen`)}
            ${field('Aangekomen om', `<input type="datetime-local" name="ended_at" value="${localInput()}" required>`, `Vertrokken om ${time(day.started_at)}.`)}
            ${field('Aankomstplaats', `<input name="end_location" value="${esc(day.end_location ?? '')}" maxlength="150" placeholder="bijv. Haarlem">`)}
            <div class="grid2">
                ${field('Ik slaap', `<select name="overnight">${overnightOptions(day.overnight)}</select>`)}
                ${field('Afstand (km)', `<input type="number" inputmode="decimal" step="0.1" min="0" max="300" name="distance_km" value="${day.distance_km ?? day.tracked_km ?? ''}" placeholder="later">`, day.tracked_km ? `Volgens GPS: ${day.tracked_km} km` : '')}
            </div>
            ${field('Notitie voor mezelf', `<textarea name="notes" maxlength="5000" style="min-height:70px">${esc(day.notes ?? '')}</textarea>`, 'Niet openbaar.')}
            <div class="field">Slaapplek en foto's<small>Komen in de galerij, zichtbaar na de vertraging.</small></div>${photoStrip(day.date)}
            <button class="btn big end">${icon('flag')} Dag afsluiten</button></form>`;
    }
    if (s.kind === 'rest') {
        return `<form class="sheet" data-form="rest">${sheetHead('Rustdag')}
            ${field('Dag', `<input type="date" name="date" value="${localDate()}" max="${localDate()}" required>`)}
            ${field('Land', `<select name="country_id">${countryOptions(defaultCountry())}</select>`)}
            ${field('Ik slaap', `<select name="overnight">${overnightOptions(null)}</select>`)}
            <button class="btn big">${icon('moon')} Opslaan</button></form>`;
    }
    if (s.kind === 'edit' || s.kind === 'day-new') {
        const d = day ?? { date: localDate(), type: 'walk' };
        const types = db.ref.day_types.map((t) => `<option value="${t.value}" ${d.type === t.value ? 'selected' : ''}>${esc(t.label)}</option>`).join('');
        return `<form class="sheet" data-form="edit">${sheetHead(day ? `Dag ${dayNumber(d.date)}` : 'Dag toevoegen')}${errorBox(day)}
            ${day ? `<p class="muted" style="margin:0">${esc(longDate(d.date))}</p><input type="hidden" name="date" value="${d.date}">${photoStrip(d.date)}` : field('Dag', `<input type="date" name="date" value="${d.date}" max="${localDate()}" required>`)}
            ${field('Soort dag', `<select name="type">${types}</select>`)}
            <div class="grid2">
                ${field('Vertrokken', `<input type="datetime-local" name="started_at" value="${d.started_at ? localInput(new Date(d.started_at)) : ''}">`)}
                ${field('Aangekomen', `<input type="datetime-local" name="ended_at" value="${d.ended_at ? localInput(new Date(d.ended_at)) : ''}">`)}
                ${field('Van', `<input name="start_location" value="${esc(d.start_location ?? '')}" maxlength="150">`)}
                ${field('Naar', `<input name="end_location" value="${esc(d.end_location ?? '')}" maxlength="150">`)}
                ${field('Land', `<select name="country_id">${countryOptions(d.country_id ?? defaultCountry())}</select>`)}
                ${field('Afstand (km)', `<input type="number" inputmode="decimal" step="0.1" min="0" max="300" name="distance_km" value="${d.distance_km ?? ''}" placeholder="${d.tracked_km ? `GPS: ${d.tracked_km}` : ''}">`)}
            </div>
            ${field('Ik sliep', `<select name="overnight">${overnightOptions(d.overnight)}</select>`)}
            ${field('Notitie voor mezelf', `<textarea name="notes" maxlength="5000" style="min-height:70px">${esc(d.notes ?? '')}</textarea>`, 'Niet openbaar.')}
            <button class="btn big">${icon('check')} Opslaan</button>
            ${day ? `<button type="button" class="btn ghost danger-text" data-delete-day="${d.date}">${icon('trash')} Dag verwijderen</button>` : ''}</form>`;
    }
    if (s.kind === 'translations') {
        return `<div class="sheet">${sheetHead('Vertalingen')}<p class="muted" style="margin:0">Klopt het Engels? Dan gaat het online.</p>
            ${db.translations.map((t) => `<div class="tr" data-tr-item="${t.id}">
                <div class="tr-head">${esc(t.item)} · ${esc(t.field)}</div>
                <div class="tr-nl">${esc(t.source)}</div>
                ${t.html ? `<div class="tr-en">${esc(t.english)}</div><small class="muted">Opgemaakte tekst: aanpassen kan in het beheer.</small>` : `<textarea data-tr-text="${t.id}">${esc(t.english)}</textarea>`}
                <div class="tr-actions"><button type="button" class="btn small go" data-tr="approve" data-id="${t.id}">${icon('check')} Goedkeuren</button><button type="button" class="btn small ghost" data-tr="skip" data-id="${t.id}">Overslaan</button></div>
            </div>`).join('') || '<p class="muted">Niets meer te controleren.</p>'}</div>`;
    }
    if (s.kind === 'note') {
        const n = db.notes[s.note] ?? {};
        const types = (db.ref.event_types ?? []).map((t) => `<option value="${t.value}" ${(n.type ?? 'other') === t.value ? 'selected' : ''}>${esc(t.label)}</option>`).join('');
        return `<form class="sheet" data-form="note" data-note="${n.uuid ?? ''}">${sheetHead(n.uuid ? 'Notitie' : 'Snelle notitie')}${errorBox(n)}
            ${field('Wat', `<input name="title" value="${esc(n.title ?? '')}" maxlength="150" required placeholder="bijv. Grens over, aardige boer">`)}
            ${field('Notitie', `<textarea name="description" maxlength="10000" style="min-height:90px">${esc(n.description ?? '')}</textarea>`, 'Voor later, bijv. als begin van een verhaal.')}
            <div class="grid2">
                ${field('Wanneer', `<input type="datetime-local" name="occurred_at" value="${localInput(n.occurred_at ? new Date(n.occurred_at) : new Date())}" required>`)}
                ${types ? field('Soort', `<select name="type">${types}</select>`) : ''}
            </div>
            <label class="sens"><input type="checkbox" name="here" ${n.uuid ? '' : 'checked'}> ${n.latitude ? 'Plek vervangen door waar ik nu ben' : 'Mijn plek toevoegen (GPS)'}</label>
            ${n.latitude ? `<label class="sens"><input type="checkbox" name="noplace"> Plek weghalen</label>` : ''}
            <button class="btn big">${icon('check')} Opslaan</button>
            ${n.uuid ? `<button type="button" class="btn ghost danger-text" data-note-del="${n.uuid}">${icon('trash')} Notitie verwijderen</button>` : ''}</form>`;
    }
    if (s.kind === 'expense') {
        return `<form class="sheet" data-form="expense">${sheetHead('Uitgave')}
            ${field('Bedrag (€)', '<input name="amount" inputmode="decimal" required autocomplete="off" placeholder="bijv. 12,50">', 'Geld terug? Zet er een min voor.')}
            ${field('Waaraan', '<input name="note" maxlength="200" placeholder="bijv. boodschappen, camping">')}
            ${field('Dag', `<input type="date" name="date" value="${localDate()}" required>`)}
            <button class="btn big">${icon('check')} Toevoegen</button></form>`;
    }
    return '';
}

const settingsCard = () => `<div class="card"><h2>Instellingen</h2>
    <label class="publish">${icon('image')}<span class="grow">Foto's alleen via wifi<small>Scheelt mobiele data; tekst en dagen gaan altijd mee.</small></span><input type="checkbox" class="switch" data-wifi ${db.wifiOnly ? 'checked' : ''}></label>
    <p class="muted" style="font-size:.85rem">App-versie ${esc(db.appVersion ?? '?')}</p></div>`;

// ---------- Budget (private) ----------
function budgetNumbers() {
    const b = db.budget;
    const deleted = new Set(db.deletedExpenses);
    const local = Object.values(db.expenses);
    const server = (b?.expenses ?? []).filter((e) => !deleted.has(e.uuid) && !db.expenses[e.uuid]);
    const change = local.filter((e) => e.dirty).reduce((sum, e) => sum + e.amount, 0) - (b?.expenses ?? []).filter((e) => deleted.has(e.uuid)).reduce((sum, e) => sum + e.amount, 0);
    const spent = (b?.spent ?? 0) + change;
    const days = b?.days || 1;
    const daily = db.budgetDaily?.value;
    return { b, daily, days, spent, change, list: [...local, ...server].sort((x, y) => y.date.localeCompare(x.date)).slice(0, 80), allowance: daily ? daily * days : null };
}

function budgetChart({ b, daily, change }) {
    const series = (b?.series ?? []).map(([date, total], i, all) => [date, total + (i === all.length - 1 ? change : 0)]);
    if (series.length < 2 || !daily) return '';
    const w = 320, h = 150, max = Math.max(daily * series.length, ...series.map(([, v]) => v)) || 1;
    const x = (i) => (i / (series.length - 1)) * w;
    const y = (v) => h - (Math.max(0, v) / max) * (h - 8);
    const line = (values) => values.map((v, i) => `${x(i).toFixed(1)},${y(v).toFixed(1)}`).join(' ');
    return `<svg class="chart" viewBox="0 -4 ${w} ${h + 8}" preserveAspectRatio="none" aria-hidden="true">
        <polyline class="allow" points="${line(series.map((_, i) => daily * (i + 1)))}"/>
        <polyline class="spent" points="${line(series.map(([, v]) => v))}"/></svg>
        <div class="legend"><span class="allow">budget</span><span class="spent">uitgegeven</span></div>`;
}

function budgetView() {
    const n = budgetNumbers();
    const diff = n.allowance === null ? null : n.allowance - n.spent;
    return `<div class="card budget">
        ${diff === null ? `<h2>Nog geen dagbudget</h2><p class="muted">Stel een bedrag per dag in; dan zie je hoe je ervoor staat.</p>`
            : `<span class="kicker">${diff >= 0 ? 'onder budget' : 'boven budget'}</span><div class="amount ${diff >= 0 ? 'ok' : 'over'}">${eur(Math.abs(diff))}</div>
            <p class="muted">${eur(n.spent)} uitgegeven van ${eur(n.allowance)} · ${n.days} dag${n.days === 1 ? '' : 'en'} × ${eur(n.daily)}</p>`}
        ${budgetChart(n)}
        <div class="actions">
            <button class="btn big go" data-open="expense">${icon('plus')} Uitgave toevoegen</button>
            <button class="btn ghost" data-budget-daily>${icon('wallet')} Dagbudget: ${n.daily ? eur(n.daily) : 'instellen'}</button>
        </div></div>
        ${n.list.length ? `<div class="card"><ul class="list">${n.list.map((e) => `<li class="row" data-exp-del="${e.uuid}">
            <div class="main"><div class="title">${esc(e.note || 'Uitgave')}</div><div class="meta">${esc(shortDate(e.date))}</div></div>
            <strong>${eur(e.amount)}</strong>${stamp(e)}</li>`).join('')}</ul></div>` : ''}`;
}

// ---------- Story editor ----------
const BLOCK = { text: ['text', 'Tekst'], heading: ['heading', 'Kopje'], photo: ['image', 'Foto'], raw: ['eye', 'Vast onderdeel'] };

function openEditor(id) {
    const story = id === 'new' ? newStory() : clone(db.stories[id]);
    if (!story.blocks.length) story.blocks.push({ type: 'text', text: '' });
    db.editing = { story, isNew: id === 'new', changed: false };
    save();
    redrawEditor();
    window.scrollTo(0, 0);
}
function closeEditor() {
    db.editing = null;
    save();
    render();
}
const edited = () => { db.editing.changed = true; save(); };

function editorView() {
    const { story: s, isNew } = db.editing;
    const original = db.stories[s.uuid];
    const cover = s.cover?.url ?? photoUrl(s.cover?.photo);
    const dates = sortedDays().reverse().slice(0, 60);
    return `<div class="editor">
        <div class="bar">
            <button class="icon-btn" data-ed="back" aria-label="Terug">${icon('back')}</button>
            <span class="grow">${isNew ? 'Nieuw verhaal' : 'Verhaal'}</span>
            ${s.local ? `<button class="icon-btn" data-ed="discard" aria-label="Weggooien">${icon('trash')}</button>` : ''}
            ${!isNew && s.preview_url ? `<a class="icon-btn" href="${esc(s.preview_url)}" target="_blank" aria-label="Voorbeeld op de website">${icon('eye')}</a>` : ''}
            ${!isNew && s.insta_url ? `<a class="icon-btn" href="${esc(s.insta_url)}" target="_blank" aria-label="Insta-story maken">${icon('share')}</a>` : ''}
            <button class="btn small go" data-ed="save">${icon('check')} Bewaren</button>
        </div>
        ${errorBox(original)}
        <button class="cover ${cover ? 'has' : ''}" data-ed="cover" ${cover ? `style="background-image:url('${esc(cover)}')"` : ''}>
            <span>${icon('camera')} ${cover ? 'Andere omslagfoto' : 'Omslagfoto kiezen'}</span>
        </button>
        <div class="paper">
            <input class="title-input" data-f="title" value="${esc(s.title)}" placeholder="Titel" maxlength="200">
            <textarea class="excerpt-input" data-f="excerpt" maxlength="400" placeholder="Korte inleiding (staat bovenaan en in de lijst)">${esc(s.excerpt ?? '')}</textarea>
            <div class="grid2">
                ${field('Soort', `<select data-f="type"><option value="diary" ${s.type === 'diary' ? 'selected' : ''}>Dagboek</option><option value="preparation" ${s.type === 'preparation' ? 'selected' : ''}>Voorbereiding</option></select>`)}
                ${field('Bij dag', `<select data-f="date"><option value="">—</option>${dates.map((d) => `<option value="${d.date}" ${s.date === d.date ? 'selected' : ''}>Dag ${dayNumber(d.date)} · ${shortDate(d.date)}</option>`).join('')}</select>`)}
            </div>
            <label class="publish">${icon('globe')}<span class="grow">Online zetten<small>${publishHint(s.published)}</small></span><input type="checkbox" class="switch" data-f="published" ${s.published ? 'checked' : ''}></label>
        </div>
        <div class="blocks">${s.blocks.map(blockView).join('')}</div>
        <nav class="addbar">
            <button data-add="text">${icon('text')} Tekst</button>
            <button data-add="heading">${icon('heading')} Kopje</button>
            <button data-add="photo">${icon('image')} Foto</button>
            <button data-add="camera">${icon('camera')} Camera</button>
        </nav>
    </div>`;
}
const publishHint = (on) => (on ? 'Bezoekers zien dit verhaal (dagboek: na de vertraging).' : 'Nu een concept: alleen jij ziet het.');

function blockView(b, i) {
    const [ico, name] = BLOCK[b.type] ?? BLOCK.raw;
    const last = db.editing.story.blocks.length - 1;
    const tools = `<div class="tools"><span class="kind">${icon(ico)} ${b.type === 'raw' ? esc(b.label || name) : name}</span>
        <button class="icon-btn" data-move="-1" data-i="${i}" ${i === 0 ? 'disabled' : ''} aria-label="Omhoog">${icon('up')}</button>
        <button class="icon-btn" data-move="1" data-i="${i}" ${i === last ? 'disabled' : ''} aria-label="Omlaag">${icon('down')}</button>
        <button class="icon-btn danger" data-remove="${i}" aria-label="Weghalen">${icon('trash')}</button></div>`;
    if (b.type === 'text') return `<div class="block">${tools}<textarea data-b="${i}" data-k="text" placeholder="Vertel… (een witregel begint een nieuwe alinea)">${esc(b.text)}</textarea></div>`;
    if (b.type === 'heading') return `<div class="block">${tools}<input class="heading" data-b="${i}" data-k="text" value="${esc(b.text)}" placeholder="Kopje" maxlength="150"></div>`;
    if (b.type === 'photo') return `<div class="block photo size-${b.size || 'full'} align-${b.align || 'left'}">${tools}<img src="${esc(b.url ?? photoUrl(b.photo) ?? '')}" alt=""><input data-b="${i}" data-k="caption" value="${esc(b.caption ?? '')}" placeholder="onderschrift…" maxlength="300">
        <div class="grid2">
            ${field('Breedte', `<select data-b="${i}" data-k="size">${[['full', 'Volle breedte'], ['half', 'Halve breedte'], ['quarter', 'Kwart breedte']].map(([v, l]) => `<option value="${v}" ${(b.size || 'full') === v ? 'selected' : ''}>${l}</option>`).join('')}</select>`)}
            ${(b.size || 'full') === 'full' ? '' : field('Tekst ernaast', `<select data-b="${i}" data-k="align">${[['left', 'Foto links'], ['right', 'Foto rechts'], ['center', 'Midden (geen tekst ernaast)']].map(([v, l]) => `<option value="${v}" ${(b.align || 'left') === v ? 'selected' : ''}>${l}</option>`).join('')}</select>`)}
        </div><label class="sens"><input type="checkbox" data-b="${i}" data-k="sensitive" ${b.sensitive ? 'checked' : ''}> Gevoelig (wazig tot je erop tikt)</label></div>`;
    return `<div class="block raw">${tools}<div class="preview">${esc(stripTags(b.html).slice(0, 300)) || '…'}</div><small class="muted">Blijft zoals het is; aanpassen in het beheer.</small></div>`;
}

function saveEditor() {
    const s = db.editing.story;
    s.title = s.title.trim();
    if (!s.title) { toast('Geef het verhaal een titel'); $('[data-f="title"]')?.focus(); return; }
    s.blocks = s.blocks.filter((b) => b.type === 'photo' || b.type === 'raw' || String(b.text ?? '').trim());
    db.editing = null;
    putStory(s);
    toast(s.published ? 'Bewaard, gaat online zodra er signaal is' : 'Bewaard als concept');
    render();
}

function loginView() {
    return `<div class="login">
        ${icon('walker', 'walker')}
        <h1>Travel with Coen</h1>
        <span class="hand">mijn reisdagboek</span>
        <form data-form="login">
            ${field('E-mailadres', '<input type="email" name="email" autocomplete="username" required>')}
            ${field('Wachtwoord', '<input type="password" name="password" autocomplete="current-password" required>')}
            <div class="error" data-login-error hidden></div>
            <button class="btn big">Inloggen</button>
            ${pending().length ? `<p class="muted" style="margin-top:12px">${pending().length} wijziging(en) op deze telefoon gaan mee na het inloggen.</p>` : ''}
            <details class="adv"><summary>Server</summary>${field('Adres', `<input name="server" value="${esc(db.server)}" inputmode="url">`, 'Alleen aanpassen om te testen.')}</details>
        </form></div>`;
}

function bindLogin() {
    $('[data-form="login"]').addEventListener('submit', async (event) => {
        event.preventDefault();
        const form = new FormData(event.target);
        const errorEl = $('[data-login-error]');
        const button = event.target.querySelector('button.btn');
        button.disabled = true;
        button.textContent = 'Bezig…';
        db.server = String(form.get('server') || DEFAULT_SERVER).trim();
        try {
            const result = await api('/api/app/login', { method: 'POST', body: JSON.stringify({ email: form.get('email'), password: form.get('password'), device: navigator.userAgent.match(/Android [\d.]+; ([^;)]+)/)?.[1] ?? 'Android' }) });
            db.token = result.token;
            db.name = result.name;
            applyState(result.state);
            save();
            render();
            sync();
            checkUpdate();
        } catch (e) {
            errorEl.hidden = false;
            errorEl.textContent = !e.status ? 'Geen verbinding met de server. Inloggen kan alleen met signaal (één keer).' : e.message;
            button.disabled = false;
            button.textContent = 'Inloggen';
        }
    });
}

// ---------- Events ----------
const value = (form, name) => { const v = form.get(name); return v === null || v === '' ? null : String(v).trim(); };
const iso = (local) => (local ? new Date(local).toISOString() : null);

document.addEventListener('click', async (event) => {
    const t = event.target.closest('[data-tab],[data-open],[data-close],[data-sync],[data-story],[data-day-photo],[data-ed],[data-add],[data-move],[data-remove],[data-delete-day],[data-tr],[data-exp-del],[data-budget-daily],[data-note-del]');
    if (!t || t.disabled) return;
    const d = t.dataset;
    if (d.tab) { tab = d.tab; sheet = null; render(); window.scrollTo(0, 0); }
    if (d.open) { sheet = { kind: d.open, date: d.date, note: d.note }; render(); }
    if ('close' in d) { sheet = null; render(); }
    if ('sync' in d) {
        // Retry everything, also what was refused before (it may have been fixed meanwhile).
        Object.values(db.days).concat(Object.values(db.stories), Object.values(db.notes)).forEach((x) => { if (x.dirty) x.error = null; });
        sync({ manual: true });
    }
    if (d.story) { sheet = null; openEditor(d.story); }
    if (d.dayPhoto) {
        const blobs = await pickPhotos({ camera: 'camera' in d });
        if (!blobs.length) return;
        const caption = (prompt(blobs.length === 1 ? 'Onderschrift (mag leeg blijven)' : 'Onderschrift voor deze foto\'s (mag leeg blijven)') ?? '').trim();
        await addPhotos(blobs, { for: 'day', date: d.dayPhoto, caption });
        toast(blobs.length === 1 ? 'Foto bewaard' : `${blobs.length} foto's bewaard`);
        const strip = t.closest('.photos');
        if (sheet && strip) strip.outerHTML = photoStrip(d.dayPhoto); else render();
        sync();
    }
    if (d.deleteDay) {
        if (!confirm(`Dag ${dayNumber(d.deleteDay)} verwijderen, ook op de website?`)) return;
        delete db.days[d.deleteDay];
        db.deletedDays = [...new Set([...db.deletedDays, d.deleteDay])];
        for (const p of [...photos.values()]) if (p.for === 'day' && p.date === d.deleteDay && !p.uploaded) await dropPhoto(p.uuid);
        sheet = null;
        save();
        render();
        sync();
        toast('Dag verwijderd');
    }
    if (d.tr) {
        const id = Number(d.id);
        db.translationActions.push({ id, action: d.tr, english: $(`[data-tr-text="${id}"]`)?.value ?? null });
        db.translations = db.translations.filter((x) => x.id !== id);
        t.closest('.tr')?.remove();
        save();
        renderSync();
        sync();
        toast(d.tr === 'approve' ? 'Goedgekeurd' : 'Overgeslagen');
    }
    if (d.expDel) {
        const e = db.expenses[d.expDel] ?? db.budget?.expenses?.find((x) => x.uuid === d.expDel);
        if (!e || !confirm(`${e.note || 'Uitgave'} (${eur(e.amount)}) verwijderen?`)) return;
        if (db.budget?.expenses?.some((x) => x.uuid === d.expDel)) db.deletedExpenses.push(d.expDel);
        delete db.expenses[d.expDel];
        save();
        render();
        sync();
    }
    if (d.noteDel) {
        if (!confirm('Deze notitie verwijderen?')) return;
        if (!db.notes[d.noteDel]?.local) db.deletedNotes.push(d.noteDel);
        delete db.notes[d.noteDel];
        sheet = null;
        save();
        render();
        sync();
    }
    if ('budgetDaily' in d) {
        const answer = prompt('Dagbudget in euro', db.budgetDaily?.value ?? '');
        if (answer === null) return;
        const value = answer.trim() === '' ? null : Number(answer.replace(',', '.'));
        if (value !== null && !(value >= 0)) { alert('Vul een bedrag in, bijv. 40'); return; }
        db.budgetDaily = { value, dirty: true };
        save();
        render();
        sync();
    }

    // Story editor
    const s = db.editing?.story;
    if (!s) return;
    if (d.ed === 'back') {
        if (db.editing.changed && !confirm('Je wijzigingen weggooien?')) return;
        closeEditor();
    }
    if (d.ed === 'save') saveEditor();
    if (d.ed === 'discard') {
        if (!confirm('Dit verhaal weggooien? Het is nog niet verstuurd.')) return;
        for (const id of storyPhotoIds(s)) await dropPhoto(id);
        delete db.stories[s.uuid];
        closeEditor();
        toast('Weggegooid');
    }
    if (d.ed === 'cover') {
        const [blob] = await pickPhotos({ multiple: false });
        if (!blob) return;
        const [id] = await addPhotos([blob], { for: 'story' });
        s.cover = { photo: id };
        edited();
        redrawEditor();
    }
    if (d.add) {
        if (d.add === 'photo' || d.add === 'camera') {
            const ids = await addPhotos(await pickPhotos({ camera: d.add === 'camera' }), { for: 'story' });
            if (!ids.length) return;
            ids.forEach((id) => s.blocks.push({ type: 'photo', photo: id, caption: '' }));
        } else {
            s.blocks.push({ type: d.add, text: '' });
        }
        edited();
        const y = window.scrollY;
        redrawEditor();
        window.scrollTo(0, y);
        const blocks = document.querySelectorAll('.block');
        blocks[blocks.length - 1]?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        if (d.add === 'text' || d.add === 'heading') blocks[blocks.length - 1]?.querySelector('textarea,input')?.focus({ preventScroll: true });
    }
    if (d.move) {
        const i = Number(d.i);
        const j = i + Number(d.move);
        [s.blocks[i], s.blocks[j]] = [s.blocks[j], s.blocks[i]];
        edited();
        redrawEditor();
        document.querySelectorAll('.block')[j]?.scrollIntoView({ block: 'center' });
    }
    if (d.remove !== undefined) {
        const b = s.blocks[Number(d.remove)];
        if ((b.type !== 'text' && b.type !== 'heading') || String(b.text).trim()) {
            if (!confirm(b.type === 'photo' ? 'Deze foto uit het verhaal halen?' : 'Dit stuk weghalen?')) return;
        }
        const y = window.scrollY;
        s.blocks.splice(Number(d.remove), 1);
        edited();
        redrawEditor();
        window.scrollTo(0, y);
    }
});

// Typing in the editor changes the story without redrawing (keeps the keyboard and cursor where they are).
function editorInput(event) {
    const s = db.editing?.story;
    const t = event.target;
    if (t.tagName === 'TEXTAREA') grow(t);
    if (!s) return;
    if (t.dataset.b !== undefined) {
        const b = s.blocks[Number(t.dataset.b)];
        b[t.dataset.k] = t.type === 'checkbox' ? t.checked : t.value;
        if (event.type === 'change' && (t.dataset.k === 'size' || t.dataset.k === 'align')) { const y = window.scrollY; edited(); redrawEditor(); window.scrollTo(0, y); return; }
        if (b.type === 'text') delete b.html; // changed text is sent as text; untouched text keeps its formatting
    } else if (t.dataset.f) {
        s[t.dataset.f] = t.type === 'checkbox' ? t.checked : t.dataset.f === 'date' ? t.value || null : t.value;
        if (t.dataset.f === 'published') t.closest('.publish').querySelector('small').textContent = publishHint(t.checked);
    } else return;
    edited();
}
document.addEventListener('input', editorInput);
document.addEventListener('change', editorInput);
document.addEventListener('change', (event) => { if (event.target.matches('[data-wifi]')) { db.wifiOnly = event.target.checked; save(); sync(); } });

document.addEventListener('submit', async (event) => {
    const kind = event.target.dataset.form;
    if (kind === 'login') return;
    event.preventDefault();
    const f = new FormData(event.target);

    if (kind === 'start') {
        const startedAt = value(f, 'started_at');
        const date = startedAt.slice(0, 10); // the local date where I am
        if (db.days[date]?.started_at && !confirm(`Er is al een dag op ${longDate(date)}. Opnieuw starten?`)) return;
        sheet = null;
        putDay({ date, type: db.days[date]?.type ?? 'walk', started_at: iso(startedAt), ended_at: null, start_location: value(f, 'start_location'), country_id: Number(value(f, 'country_id')) || null });
        toast('Goede tocht!');
    }
    if (kind === 'end') {
        const day = db.days[sheet.date];
        const endedAt = iso(value(f, 'ended_at'));
        if (new Date(endedAt) <= new Date(day.started_at)) { alert(`Aankomst moet na vertrek (${time(day.started_at)}) liggen.`); return; }
        sheet = null;
        putDay({ date: day.date, ended_at: endedAt, end_location: value(f, 'end_location'), overnight: value(f, 'overnight'), distance_km: value(f, 'distance_km') === null ? null : Number(value(f, 'distance_km')), notes: value(f, 'notes') });
        toast('Lekker gelopen!');
    }
    if (kind === 'rest') {
        const date = value(f, 'date');
        sheet = null;
        putDay({ date, type: 'rest', country_id: Number(value(f, 'country_id')) || null, overnight: value(f, 'overnight'), distance_km: db.days[date]?.distance_km ?? 0 });
        toast('Rustdag opgeslagen');
    }
    if (kind === 'note') {
        const old = db.notes[event.target.dataset.note] ?? null;
        const id = old?.uuid ?? uuid();
        const note = { ...(old ?? { local: true, rev: 0 }), uuid: id, title: value(f, 'title'), description: value(f, 'description'), occurred_at: iso(value(f, 'occurred_at')), type: value(f, 'type') ?? 'other', dirty: true, error: null };
        note.rev = (note.rev ?? 0) + 1;
        if (f.get('noplace')) Object.assign(note, { latitude: null, longitude: null });
        sheet = null;
        render();
        if (f.get('here')) {
            toast('Plek zoeken…');
            const pos = await new Promise((resolve) => navigator.geolocation ? navigator.geolocation.getCurrentPosition(resolve, () => resolve(null), { enableHighAccuracy: true, timeout: 20000, maximumAge: 300000 }) : resolve(null));
            if (pos) Object.assign(note, { latitude: Math.round(pos.coords.latitude * 1e5) / 1e5, longitude: Math.round(pos.coords.longitude * 1e5) / 1e5 });
            else alert('Geen GPS-plek gevonden; de notitie is wel bewaard.');
        }
        db.notes[id] = note;
        save();
        render();
        sync();
        toast('Notitie bewaard');
    }
    if (kind === 'expense') {
        const amount = Number(String(value(f, 'amount') ?? '').replace(',', '.'));
        if (!Number.isFinite(amount) || amount === 0) { alert('Vul een bedrag in, bijv. 12,50'); return; }
        const id = uuid();
        db.expenses[id] = { uuid: id, date: value(f, 'date'), amount: Math.round(amount * 100) / 100, note: value(f, 'note'), dirty: true };
        sheet = null;
        save();
        render();
        sync();
        toast(`${eur(amount)} genoteerd`);
    }
    if (kind === 'edit') {
        const startedAt = iso(value(f, 'started_at'));
        const endedAt = iso(value(f, 'ended_at'));
        if (startedAt && endedAt && new Date(endedAt) <= new Date(startedAt)) { alert('Aankomst moet na vertrek liggen.'); return; }
        sheet = null;
        putDay({ date: value(f, 'date'), type: value(f, 'type'), started_at: startedAt, ended_at: endedAt, start_location: value(f, 'start_location'), end_location: value(f, 'end_location'), country_id: Number(value(f, 'country_id')) || null, overnight: value(f, 'overnight'), distance_km: value(f, 'distance_km') === null ? null : Number(value(f, 'distance_km')), notes: value(f, 'notes') });
        toast('Opgeslagen');
    }
});

// Sync whenever there might be signal: on start, when the network comes back, when the app returns, and every
// 20 seconds while something is waiting (the WebView does not always report that the network is back).
window.addEventListener('online', () => sync());
setInterval(() => { if (waitingCount() > pending().filter((x) => x.error).length) sync(); }, 20000);
AppPlugin?.addListener('resume', () => { sync(); checkUpdate(); });
AppPlugin?.addListener('backButton', () => {
    if (db.editing) { $('[data-ed="back"]')?.click(); } else if (sheet) { sheet = null; render(); } else if (tab !== 'today') { tab = 'today'; render(); } else { AppPlugin.minimizeApp(); }
});

store('readonly', (s) => s.getAll()).then((all) => { (all ?? []).forEach((p) => photos.set(p.uuid, p)); }).catch(() => {}).finally(() => {
    render();
    sync();
    checkUpdate();
});
