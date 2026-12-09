/*
 * Travel with Coen: the app for on the road.
 *
 * The phone is leading. Everything is saved on the phone first (localStorage) and marked "dirty"; when there
 * is signal the dirty items go to the server (POST /api/app/sync), which stores them as they are and answers
 * with its current state. Journey days are matched on their date, stories on their id (uuid).
 * Server side: app/Http/Controllers/Api/AppController.php.
 */
const Cap = window.Capacitor;
const AppPlugin = Cap?.Plugins?.App;
const KEY = 'twc-app-v1';
const DEFAULT_SERVER = 'https://travelwithcoen.com';

// ---------- Storage ----------
const blank = () => ({ server: DEFAULT_SERVER, token: null, name: null, days: {}, stories: {}, ref: { countries: [], overnight: [], day_types: [], current_country_id: null }, lastSync: null, update: null });
let db;
try { db = { ...blank(), ...JSON.parse(localStorage.getItem(KEY) || '{}') }; } catch { db = blank(); }
const save = () => localStorage.setItem(KEY, JSON.stringify(db));

// ---------- Small helpers ----------
const $ = (sel, el = document) => el.querySelector(sel);
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const pad = (n) => String(n).padStart(2, '0');
const localDate = (d = new Date()) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
const localInput = (d = new Date()) => `${localDate(d)}T${pad(d.getHours())}:${pad(d.getMinutes())}`; // for <input type=datetime-local>
const time = (iso) => (iso ? new Date(iso).toLocaleTimeString('nl-NL', { hour: '2-digit', minute: '2-digit' }) : '');
const longDate = (date) => new Date(`${date}T12:00:00`).toLocaleDateString('nl-NL', { weekday: 'long', day: 'numeric', month: 'long' });
const uuid = () => (crypto.randomUUID ? crypto.randomUUID() : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => { const r = (Math.random() * 16) | 0; return (c === 'x' ? r : (r & 0x3) | 0x8).toString(16); }));
const country = (id) => db.ref.countries.find((c) => c.id === Number(id));
const label = (list, value) => db.ref[list].find((o) => o.value === value)?.label ?? value ?? '';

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

// ---------- Days ----------
const sortedDays = () => Object.values(db.days).sort((a, b) => a.date.localeCompare(b.date));
/** Day number by position (like the website): the earliest known day keeps its server number, the rest count on. */
function dayNumber(date) {
    const days = sortedDays();
    const first = days[0];
    const base = first?.number ?? 1;
    return base + days.findIndex((d) => d.date === date);
}
const openDays = () => sortedDays().filter((d) => d.started_at && !d.ended_at);
const lastDay = () => sortedDays().filter((d) => d.date <= localDate()).pop();

function putDay(day) {
    db.days[day.date] = { ...db.days[day.date], ...day, dirty: true, error: null, rev: (db.days[day.date]?.rev ?? 0) + 1 };
    save();
    render();
    sync();
}

function putStory(story) {
    db.stories[story.uuid] = { ...db.stories[story.uuid], ...story, dirty: true, error: null, rev: (db.stories[story.uuid]?.rev ?? 0) + 1, updatedAt: new Date().toISOString() };
    save();
    render();
    sync();
}

const pending = () => [...Object.values(db.days), ...Object.values(db.stories)].filter((x) => x.dirty);

// ---------- Server ----------
let syncing = false;
let syncError = null;

async function api(path, options = {}) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), 25000);
    try {
        const response = await fetch(db.server.replace(/\/$/, '') + path, {
            ...options,
            signal: controller.signal,
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', ...(db.token ? { Authorization: `Bearer ${db.token}` } : {}), ...options.headers },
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
    const serverDates = new Set(state.days.map((d) => d.date));
    const oldest = state.days.at(-1)?.date;
    for (const day of state.days) {
        if (!db.days[day.date]?.dirty) db.days[day.date] = { ...day, dirty: false, rev: 0 };
        else db.days[day.date].number = day.number;
    }
    // Days removed in the CMS disappear here too (only clean ones, within the period the server sent).
    for (const date of Object.keys(db.days)) {
        if (!serverDates.has(date) && !db.days[date].dirty && oldest && date >= oldest) delete db.days[date];
    }
    for (const story of state.stories) {
        if (db.stories[story.uuid]) db.stories[story.uuid].published = story.published;
    }
}

async function sync({ manual = false } = {}) {
    if (!db.token || syncing) return;
    syncing = true;
    renderSync();
    const days = Object.values(db.days).filter((d) => d.dirty && !d.error);
    const stories = Object.values(db.stories).filter((s) => s.dirty && !s.error);
    const sent = new Map([...days.map((d) => [`day:${d.date}`, d.rev]), ...stories.map((s) => [`story:${s.uuid}`, s.rev])]);
    try {
        const result = await api('/api/app/sync', {
            method: 'POST',
            body: JSON.stringify({
                days: days.map(({ date, type, started_at, ended_at, start_location, end_location, country_id, overnight, distance_km, notes }) => ({ date, type, started_at, ended_at, start_location, end_location, country_id, overnight, distance_km, notes })),
                stories: stories.map(({ uuid: id, title, body, date }) => ({ uuid: id, title, body, date })),
            }),
        });
        // Saved, unless changed again on the phone while the request was underway.
        for (const date of result.saved.days) if (db.days[date]?.rev === sent.get(`day:${date}`)) db.days[date].dirty = false;
        for (const id of result.saved.stories) if (db.stories[id]?.rev === sent.get(`story:${id}`)) db.stories[id].dirty = false;
        for (const r of result.rejected) {
            const item = r.kind === 'day' ? db.days[r.key] : db.stories[r.key];
            if (item) item.error = Object.values(r.errors).flat().join(' ');
        }
        applyState(result.state);
        db.lastSync = new Date().toISOString();
        syncError = null;
        save();
        if (manual) toast('Alles gesynchroniseerd');
    } catch (e) {
        if (e.status === 401) {
            db.token = null;
            save();
            toast('Opnieuw inloggen nodig; je wijzigingen blijven bewaard');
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
let sheet = null; // { kind, ... } when a form is open

function render() {
    const app = $('#app');
    if (!db.token) {
        app.innerHTML = loginView();
        bindLogin();
        return;
    }
    app.innerHTML = `
        <div class="top">
            <h1>Travel with Coen</h1>
            <div class="sub">${esc(longDate(localDate()))}</div>
            <div class="sync" data-sync></div>
        </div>
        ${db.update ? `<div class="update"><p><strong>Versie ${esc(db.update.version)}</strong> is er.${db.update.notes ? ` ${esc(db.update.notes)}` : ''}</p><a class="btn small" href="${esc(db.update.url)}">Bijwerken</a></div>` : ''}
        <main>${tab === 'today' ? todayView() : tab === 'days' ? daysView() : storiesView()}</main>
        <nav class="tabs">
            ${[['today', '☀️', 'Vandaag'], ['days', '📅', 'Dagen'], ['stories', '✏️', 'Verhalen']].map(([id, ico, text]) => `<button data-tab="${id}" ${tab === id ? 'aria-current="page"' : ''}><span class="ico">${ico}</span>${text}</button>`).join('')}
        </nav>
        ${sheet ? sheetView() : ''}`;
    renderSync();
}

function renderSync() {
    const el = $('[data-sync]');
    if (!el) return;
    const waiting = pending();
    const errors = waiting.filter((x) => x.error).length;
    el.className = `sync${errors ? ' error' : waiting.length ? ' pending' : ''}`;
    const msg = syncing ? 'Bezig met synchroniseren…'
        : errors ? `${errors} wijziging(en) geweigerd door de server: zie "Geweigerd" bij Dagen of Verhalen`
        : waiting.length ? `${waiting.length} wijziging(en) wachten op signaal${syncError ? ` (${esc(syncError)})` : ''}`
        : `Alles gesynchroniseerd${db.lastSync ? ` · ${time(db.lastSync)}` : ''}`;
    el.innerHTML = `<span class="dot"></span><span class="msg">${msg}</span>${syncing ? '' : '<button data-sync-now>Nu</button>'}`;
}

function badge(item) {
    if (item.error) return '<span class="badge err">Geweigerd</span>';
    if (item.dirty) return '<span class="badge">Wacht op signaal</span>';
    return '';
}

function todayView() {
    const today = db.days[localDate()];
    const open = openDays().filter((d) => d.date !== localDate());
    const parts = open.map((d) => `
        <div class="card warn">
            <h2>Dag ${dayNumber(d.date)} is nog niet beëindigd</h2>
            <p class="muted">${esc(longDate(d.date))}, vertrokken om ${time(d.started_at)}${d.start_location ? ` uit ${esc(d.start_location)}` : ''}</p>
            <button class="btn end" data-open="end" data-date="${d.date}">Deze dag eindigen</button>
        </div>`);

    if (!today) {
        parts.push(`
            <div class="card">
                <h2>Nog geen reisdag vandaag</h2>
                <p class="muted">Werkt ook zonder signaal: het gaat mee zodra je weer bereik hebt.</p>
                <button class="btn big" data-open="start">▶ Reisdag starten</button>
                <button class="btn light" data-open="rest">🌙 Rustdag</button>
            </div>`);
    } else if (today.type === 'rest') {
        parts.push(`<div class="card"><h2>Dag ${dayNumber(today.date)} · rustdag ${badge(today)}</h2>
            <p class="muted">${today.overnight ? esc(label('overnight', today.overnight)) : 'Lekker uitrusten.'}</p>
            <button class="btn ghost" data-open="edit" data-date="${today.date}">Bewerken</button></div>`);
    } else if (today.started_at && !today.ended_at) {
        parts.push(`<div class="card"><h2>Dag ${dayNumber(today.date)} · onderweg ${badge(today)}</h2>
            <p class="muted">Vertrokken om ${time(today.started_at)}${today.start_location ? ` uit ${esc(today.start_location)}` : ''}</p>
            <button class="btn big end" data-open="end" data-date="${today.date}">■ Reisdag eindigen</button>
            <button class="btn ghost" data-open="edit" data-date="${today.date}">Vertrektijd of plaats aanpassen</button></div>`);
    } else {
        parts.push(`<div class="card"><h2>Dag ${dayNumber(today.date)} ✓ ${badge(today)}</h2>
            <p class="muted">${esc(today.start_location || '?')} → ${esc(today.end_location || '?')}${today.distance_km ? ` · ${today.distance_km} km` : ''}${today.started_at ? ` · ${time(today.started_at)}–${time(today.ended_at)}` : ''}</p>
            <button class="btn ghost" data-open="edit" data-date="${today.date}">Bewerken</button></div>`);
    }
    parts.push(`<div class="card"><h2>Iets opschrijven?</h2><p class="muted">Een verhaal wordt een concept op de website; publiceren doe je in het beheer.</p>
        <button class="btn light" data-open="story">✏️ Nieuw verhaal</button></div>`);
    return parts.join('');
}

function daysView() {
    const days = sortedDays().reverse();
    if (!days.length) return '<div class="card"><p class="muted">Nog geen reisdagen.</p></div>';
    return `<div class="card"><ul class="list">${days.map((d) => `
        <li class="row" data-open="edit" data-date="${d.date}">
            <div class="main">
                <div class="title">Dag ${dayNumber(d.date)} · ${esc(longDate(d.date))}</div>
                <div class="meta">${d.type === 'rest' ? 'Rustdag' : d.type === 'transport' ? 'Transport' : `${esc(d.start_location || '?')} → ${esc(d.end_location || (d.ended_at ? '?' : 'onderweg'))}${d.distance_km ? ` · ${d.distance_km} km` : ''}`}</div>
            </div>${badge(d)}
        </li>`).join('')}</ul></div>
        <button class="btn ghost" data-open="day-new">Dag toevoegen (vergeten)</button>`;
}

function storiesView() {
    const stories = Object.values(db.stories).sort((a, b) => b.updatedAt.localeCompare(a.updatedAt));
    return `<button class="btn big" data-open="story">✏️ Nieuw verhaal</button>
        <div class="card" style="margin-top:14px">${stories.length ? `<ul class="list">${stories.map((s) => `
            <li class="row" data-open="story" data-uuid="${s.uuid}">
                <div class="main"><div class="title">${esc(s.title || 'Zonder titel')}</div><div class="meta">${esc((s.body || '').slice(0, 80))}</div></div>
                ${s.published ? '<span class="badge ok">Gepubliceerd</span>' : badge(s) || '<span class="badge ok">Concept online</span>'}
            </li>`).join('')}</ul>` : '<p class="muted">Verhalen die je hier schrijft komen als concept in het beheer. Daar voeg je foto\'s toe en publiceer je ze.</p>'}</div>`;
}

const countryOptions = (selected) => `<option value="">—</option>${db.ref.countries.map((c) => `<option value="${c.id}" ${Number(selected) === c.id ? 'selected' : ''}>${esc(c.flag)} ${esc(c.name)}</option>`).join('')}`;
const overnightOptions = (selected) => `<option value="">—</option>${db.ref.overnight.map((o) => `<option value="${o.value}" ${selected === o.value ? 'selected' : ''}>${esc(o.label)}</option>`).join('')}`;
const field = (lbl, html, hint = '') => `<label class="field">${lbl}${hint ? `<small>${hint}</small>` : ''}${html}</label>`;
const defaultCountry = () => lastDay()?.country_id ?? db.ref.current_country_id;

function sheetView() {
    const s = sheet;
    const day = s.date ? db.days[s.date] : null;
    const head = (title) => `<header><h2>${title}</h2><button class="close" data-close aria-label="Sluiten">✕</button></header>`;
    const err = (item) => (item?.error ? `<div class="error">De server weigerde dit: ${esc(item.error)}</div>` : '');

    if (s.kind === 'start') {
        return `<form class="sheet" data-form="start">${head('Reisdag starten')}
            ${field('Vertrokken om', `<input type="datetime-local" name="started_at" value="${localInput()}" required>`, 'Later gestart door slecht bereik? Zet de tijd terug.')}
            ${field('Vertrekplaats', `<input name="start_location" value="${esc(lastDay()?.end_location ?? '')}" maxlength="150" placeholder="bijv. Lisse">`, 'Zichtbaar op de website (met vertraging).')}
            ${field('Land', `<select name="country_id">${countryOptions(defaultCountry())}</select>`)}
            <button class="btn big">▶ Starten</button></form>`;
    }
    if (s.kind === 'end') {
        return `<form class="sheet" data-form="end">${head(`Dag ${dayNumber(day.date)} eindigen`)}
            ${field('Aangekomen om', `<input type="datetime-local" name="ended_at" value="${localInput()}" required>`, `Vertrokken om ${time(day.started_at)}.`)}
            ${field('Aankomstplaats', `<input name="end_location" value="${esc(day.end_location ?? '')}" maxlength="150" placeholder="bijv. Haarlem">`)}
            ${field('Waar ik sliep', `<select name="overnight">${overnightOptions(day.overnight)}</select>`)}
            ${field('Afstand (km)', `<input type="number" inputmode="decimal" step="0.1" min="0" max="300" name="distance_km" value="${day.distance_km ?? ''}">`, 'Leeg laten mag: dan reken je het later uit in het beheer.')}
            ${field('Notities (niet openbaar)', `<input name="notes" value="${esc(day.notes ?? '')}" maxlength="5000">`)}
            <button class="btn big end">■ Eindigen</button></form>`;
    }
    if (s.kind === 'rest') {
        return `<form class="sheet" data-form="rest">${head('Rustdag')}
            ${field('Dag', `<input type="date" name="date" value="${localDate()}" max="${localDate()}" required>`)}
            ${field('Land', `<select name="country_id">${countryOptions(defaultCountry())}</select>`)}
            ${field('Waar ik sliep', `<select name="overnight">${overnightOptions(null)}</select>`)}
            <button class="btn big">🌙 Opslaan</button></form>`;
    }
    if (s.kind === 'edit' || s.kind === 'day-new') {
        const d = day ?? { date: localDate(), type: 'walk' };
        const types = db.ref.day_types.map((t) => `<option value="${t.value}" ${d.type === t.value ? 'selected' : ''}>${esc(t.label)}</option>`).join('');
        return `<form class="sheet" data-form="edit">${head(day ? `Dag ${dayNumber(d.date)}` : 'Dag toevoegen')}${err(day)}
            ${day ? `<p class="muted">${esc(longDate(d.date))}</p><input type="hidden" name="date" value="${d.date}">` : field('Dag', `<input type="date" name="date" value="${d.date}" max="${localDate()}" required>`)}
            ${field('Soort dag', `<select name="type">${types}</select>`)}
            ${field('Vertrokken om', `<input type="datetime-local" name="started_at" value="${d.started_at ? localInput(new Date(d.started_at)) : ''}">`)}
            ${field('Vertrekplaats', `<input name="start_location" value="${esc(d.start_location ?? '')}" maxlength="150">`)}
            ${field('Aangekomen om', `<input type="datetime-local" name="ended_at" value="${d.ended_at ? localInput(new Date(d.ended_at)) : ''}">`)}
            ${field('Aankomstplaats', `<input name="end_location" value="${esc(d.end_location ?? '')}" maxlength="150">`)}
            ${field('Land', `<select name="country_id">${countryOptions(d.country_id ?? defaultCountry())}</select>`)}
            ${field('Waar ik sliep', `<select name="overnight">${overnightOptions(d.overnight)}</select>`)}
            ${field('Afstand (km)', `<input type="number" inputmode="decimal" step="0.1" min="0" max="300" name="distance_km" value="${d.distance_km ?? ''}">`)}
            ${field('Notities (niet openbaar)', `<input name="notes" value="${esc(d.notes ?? '')}" maxlength="5000">`)}
            <button class="btn big">Opslaan</button></form>`;
    }
    if (s.kind === 'story') {
        const story = s.uuid ? db.stories[s.uuid] : null;
        if (story?.published) {
            return `<div class="sheet">${head(esc(story.title))}<p class="muted">Dit verhaal staat online. Aanpassen doe je in het beheer, zodat foto's en opmaak niet verloren gaan.</p><div class="card" style="white-space:pre-wrap">${esc(story.body)}</div></div>`;
        }
        const dates = sortedDays().reverse().slice(0, 30);
        return `<form class="sheet" data-form="story">${head(story ? 'Verhaal' : 'Nieuw verhaal')}${err(story)}
            <input type="hidden" name="uuid" value="${story?.uuid ?? uuid()}">
            ${field('Titel', `<input name="title" value="${esc(story?.title ?? '')}" maxlength="200" required>`)}
            ${field('Bij dag', `<select name="date"><option value="">—</option>${dates.map((d) => `<option value="${d.date}" ${(story?.date ?? localDate()) === d.date ? 'selected' : ''}>Dag ${dayNumber(d.date)} · ${esc(longDate(d.date))}</option>`).join('')}</select>`)}
            ${field('Tekst', `<textarea name="body" placeholder="Een witregel begint een nieuwe alinea.">${esc(story?.body ?? '')}</textarea>`, 'Wordt een concept op de website. Foto\'s en publiceren doe je in het beheer.')}
            <button class="btn big">Opslaan</button></form>`;
    }
    return '';
}

function loginView() {
    return `<div class="sheet login" style="animation:none">
        <h1>Travel with Coen</h1>
        <p class="hand">de app voor onderweg</p>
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

document.addEventListener('click', (event) => {
    const t = event.target.closest('[data-tab],[data-open],[data-close],[data-sync-now]');
    if (!t) return;
    if (t.dataset.tab) { tab = t.dataset.tab; sheet = null; render(); window.scrollTo(0, 0); }
    if (t.dataset.open) { sheet = { kind: t.dataset.open, date: t.dataset.date, uuid: t.dataset.uuid }; render(); }
    if (t.hasAttribute('data-close')) { sheet = null; render(); }
    if (t.hasAttribute('data-sync-now')) {
        // A rejected item can be tried again after editing; "Nu" also retries the others.
        sync({ manual: true });
    }
});

document.addEventListener('submit', (event) => {
    const kind = event.target.dataset.form;
    if (kind === 'login') return;
    event.preventDefault();
    const f = new FormData(event.target);

    if (kind === 'start') {
        const startedAt = value(f, 'started_at');
        const date = startedAt.slice(0, 10); // the local date where I am
        if (db.days[date]?.started_at && !confirm(`Er is al een dag op ${longDate(date)}. Opnieuw starten?`)) return;
        putDay({ date, type: db.days[date]?.type ?? 'walk', started_at: iso(startedAt), ended_at: null, start_location: value(f, 'start_location'), country_id: Number(value(f, 'country_id')) || null });
        toast('Goede tocht! 🥾');
    }
    if (kind === 'end') {
        const day = db.days[sheet.date];
        const endedAt = iso(value(f, 'ended_at'));
        if (new Date(endedAt) <= new Date(day.started_at)) { alert(`Aankomst moet na vertrek (${time(day.started_at)}) liggen.`); return; }
        putDay({ date: day.date, ended_at: endedAt, end_location: value(f, 'end_location'), overnight: value(f, 'overnight'), distance_km: value(f, 'distance_km') === null ? null : Number(value(f, 'distance_km')), notes: value(f, 'notes') });
        toast('Lekker gelopen! 🎉');
    }
    if (kind === 'rest') {
        const date = value(f, 'date');
        putDay({ date, type: 'rest', country_id: Number(value(f, 'country_id')) || null, overnight: value(f, 'overnight'), distance_km: db.days[date]?.distance_km ?? 0 });
        toast('Rustdag opgeslagen');
    }
    if (kind === 'edit') {
        const startedAt = iso(value(f, 'started_at'));
        const endedAt = iso(value(f, 'ended_at'));
        if (startedAt && endedAt && new Date(endedAt) <= new Date(startedAt)) { alert('Aankomst moet na vertrek liggen.'); return; }
        putDay({ date: value(f, 'date'), type: value(f, 'type'), started_at: startedAt, ended_at: endedAt, start_location: value(f, 'start_location'), end_location: value(f, 'end_location'), country_id: Number(value(f, 'country_id')) || null, overnight: value(f, 'overnight'), distance_km: value(f, 'distance_km') === null ? null : Number(value(f, 'distance_km')), notes: value(f, 'notes') });
        toast('Opgeslagen');
    }
    if (kind === 'story') {
        putStory({ uuid: value(f, 'uuid'), title: value(f, 'title'), body: value(f, 'body') ?? '', date: value(f, 'date'), published: false });
        toast('Verhaal opgeslagen');
    }
    sheet = null;
    render();
});

// Sync whenever there might be signal: on start, when the network comes back, when the app returns, and every
// 20 seconds while something is waiting (the WebView does not always report that the network is back).
window.addEventListener('online', () => sync());
setInterval(() => { if (pending().some((x) => !x.error)) sync(); }, 20000);
AppPlugin?.addListener('resume', () => { sync(); checkUpdate(); });
AppPlugin?.addListener('backButton', () => {
    if (sheet) { sheet = null; render(); } else if (tab !== 'today') { tab = 'today'; render(); } else { AppPlugin.minimizeApp(); }
});

render();
sync();
checkUpdate();
