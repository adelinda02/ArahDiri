// Modal detail global (karier, jurusan, kampus, program SMK) — hanya tampilan.
// - Satu state untuk seluruh aplikasi; DetailModalHost (di AppLayout) yang menampilkannya.
// - URL <-> modal disinkronkan di sini: ?karier=, ?jurusan=, ?kampus=, ?smk= (query lain dipertahankan).
// - Data diambil dari endpoint katalog yang SUDAH ADA lewat partial reload Inertia
//   (prop `detail` / `fields`), tanpa mengubah backend. Hasil disimpan per id selama sesi.
import { reactive } from 'vue';

export const TYPES = ['karier', 'jurusan', 'kampus', 'smk'];
export const TYPE_LABEL = { karier: 'karier', jurusan: 'jurusan', kampus: 'kampus', smk: 'program SMK' };

const COMPONENT = { karier: 'Katalog/Karier', jurusan: 'Katalog/Jurusan', kampus: 'Katalog/Kampus', smk: 'Katalog/Smk' };

/** Alamat katalog lama untuk tombol "Buka di katalog …" (rute katalog tidak diubah). */
export function catalogUrl(type, id) {
    const v = encodeURIComponent(id);
    if (type === 'karier') return `/karier/${v}`;
    if (type === 'jurusan') return /^\d+$/.test(id) ? `/jurusan/${v}` : `/jurusan?prodi=${v}`;
    if (type === 'kampus') return /^\d{6}$/.test(id) ? `/kampus/${v}` : `/kampus?pt=${v}`;
    return `/program-smk?smk=${v}`;
}

/** Ubah URL detail dari backend (mis. /karier/3324.01, /jurusan?prodi=x, /kampus?pt=001001) menjadi { type, id }. */
export function parseDetailUrl(url) {
    if (!url) return null;
    let u;
    try { u = new URL(url, window.location.origin); } catch (e) { return null; }
    const seg = u.pathname.split('/').filter(Boolean);
    const q = u.searchParams;
    if (seg[0] === 'karier') return (seg[1] || q.get('kbji')) ? { type: 'karier', id: decodeURIComponent(seg[1] || q.get('kbji')) } : null;
    if (seg[0] === 'jurusan') return (seg[1] || q.get('prodi')) ? { type: 'jurusan', id: decodeURIComponent(seg[1] || q.get('prodi')) } : null;
    if (seg[0] === 'kampus') return (seg[1] || q.get('pt')) ? { type: 'kampus', id: decodeURIComponent(seg[1] || q.get('pt')) } : null;
    if (seg[0] === 'program-smk' && q.get('smk')) return { type: 'smk', id: q.get('smk') };
    return null;
}

// ------------------------------------------------------------------ state

export const modal = reactive({
    stack: [], // [{ type, id, title?, context? }] — paling akhir = yang tampil
    version: null, // versi aset Inertia (dibutuhkan header partial reload)
    pagePath: '', // path halaman Inertia saat ini (untuk membedakan Back di halaman sama vs pindah halaman)
});
const entries = reactive({}); // 'type:id' -> { status: 'loading'|'ok'|'notfound'|'error', data }
let pushes = 0; // jumlah entri riwayat browser yang ditambahkan modal
let fromUrl = false; // modal dibuka dari URL (tidak ada entri riwayat untuk dikembalikan)
let closing = false;
let returnFocus = null;

const keyOf = (type, id) => `${type}:${id}`;
export const entryState = (e) => (e ? entries[keyOf(e.type, e.id)] : null);

// ------------------------------------------------------------------ data

let smkFields = null; // Promise daftar program SMK (sekali per sesi)

async function partial(url, component, prop) {
    const res = await fetch(url, {
        credentials: 'same-origin',
        headers: {
            Accept: 'text/html, application/xhtml+xml',
            'X-Requested-With': 'XMLHttpRequest',
            'X-Inertia': 'true',
            'X-Inertia-Version': modal.version ?? '',
            'X-Inertia-Partial-Component': component,
            'X-Inertia-Partial-Data': prop,
        },
    });
    if (res.status === 404) return { notFound: true };
    if (!res.ok) throw new Error('HTTP ' + res.status);
    const json = await res.json();
    if (json?.component !== component) throw new Error('Respons tidak dikenal');
    return { value: json.props?.[prop] ?? null };
}

function smkFromFields(fields, code) {
    for (const f of fields ?? []) {
        const p = (f.programs ?? []).find((x) => String(x.code) === String(code));
        if (p) return { kind: 'smk', id: p.code, name: p.name, field: f.name, holland: p.holland, concentrations: p.concentrations ?? [], careers: p.careers ?? [] };
    }
    return null;
}

async function fetchDetail(type, id) {
    if (type === 'smk') {
        smkFields ??= partial('/program-smk', COMPONENT.smk, 'fields').then((r) => r.value ?? []).catch((e) => { smkFields = null; throw e; });
        const d = smkFromFields(await smkFields, id);
        return d ? { status: 'ok', data: d } : { status: 'notfound' };
    }
    if (type === 'karier' && !/^[0-9.]+$/.test(id)) return { status: 'notfound' };
    const r = await partial(catalogUrl(type, id), COMPONENT[type], 'detail');
    return r.notFound || !r.value ? { status: 'notfound' } : { status: 'ok', data: r.value };
}

export async function loadEntry(e, force = false) {
    const k = keyOf(e.type, e.id);
    const cur = entries[k];
    if (!force && cur && (cur.status === 'ok' || cur.status === 'notfound' || cur.status === 'loading')) return;
    entries[k] = { status: 'loading', data: null };
    try {
        entries[k] = await fetchDetail(e.type, e.id);
    } catch (err) {
        entries[k] = { status: 'error', data: null };
    }
}

/** Isi cache dari data yang sudah dikirim halaman katalog (link lama /jurusan/123 dsb.). */
export function seedEntry(type, id, data) {
    if (data) entries[keyOf(type, String(id))] = { status: 'ok', data };
}
export function seedSmkFields(fields) {
    if (Array.isArray(fields)) smkFields = Promise.resolve(fields);
}

// ------------------------------------------------------------------ URL

export function readParam(search = window.location.search) {
    const q = new URLSearchParams(search);
    for (const t of TYPES) {
        const v = q.get(t);
        if (v) return { type: t, id: v };
    }
    return null;
}
function urlWith(e) {
    const u = new URL(window.location.href);
    TYPES.forEach((t) => u.searchParams.delete(t));
    if (e) u.searchParams.set(e.type, e.id);
    return u.pathname + u.search + u.hash;
}
const same = (a, b) => a && b && a.type === b.type && String(a.id) === String(b.id);

// ------------------------------------------------------------------ aksi

/** Buka detail. Dipanggil dari tombol mana pun: open({ type, id, title?, context? }). */
export function openDetail({ type, id, title = null, context = null }) {
    if (!TYPES.includes(type) || id === null || id === undefined || id === '') return;
    const e = { type, id: String(id), title, context };
    const top = modal.stack[modal.stack.length - 1];
    if (same(top, e)) return;
    if (!modal.stack.length) {
        returnFocus = document.activeElement;
        pushes = 0;
        fromUrl = false;
    }
    window.history.pushState(window.history.state, '', urlWith(e));
    pushes++;
    modal.stack.push(e);
    loadEntry(e);
}

/** Buka dari URL saat halaman dimuat / setelah navigasi Inertia. */
export function syncFromUrl() {
    const p = readParam();
    const top = modal.stack[modal.stack.length - 1];
    if (!p) { if (modal.stack.length) finish(); return; }
    if (same(top, p) && modal.stack.length === 1) return;
    returnFocus = null;
    pushes = 0;
    fromUrl = true;
    modal.stack.splice(0, modal.stack.length, p);
    loadEntry(p);
}

/** Halaman katalog: data detail sudah ada (link lama) → tulis ulang URL ke bentuk query & buka. */
export function openPreloaded(type, id, data, baseUrl = null) {
    seedEntry(type, id, data);
    const e = { type, id: String(id) };
    if (baseUrl) window.history.replaceState(window.history.state, '', baseUrl);
    window.history.replaceState(window.history.state, '', urlWith(e));
    returnFocus = null;
    pushes = 0;
    fromUrl = true;
    modal.stack.splice(0, modal.stack.length, e);
}

/** "← Kembali" di dalam modal. */
export function backDetail() {
    if (modal.stack.length < 2) return closeDetail();
    if (pushes > 0) return window.history.back();
    modal.stack.pop();
    window.history.replaceState(window.history.state, '', urlWith(modal.stack[modal.stack.length - 1]));
}

/** Tutup modal (X, Esc, klik di luar, "Kembali ke …"). Posisi halaman tidak berubah. */
export function closeDetail() {
    if (!modal.stack.length) return;
    if (pushes > 0) {
        closing = true;
        window.history.go(-pushes);
        return;
    }
    window.history.replaceState(window.history.state, '', urlWith(null));
    finish();
}

function finish() {
    const wasFromUrl = fromUrl;
    modal.stack.splice(0);
    pushes = 0;
    fromUrl = false;
    closing = false;
    if (wasFromUrl && readParam()) window.history.replaceState(window.history.state, '', urlWith(null));
    const el = returnFocus;
    returnFocus = null;
    if (el && document.contains(el)) setTimeout(() => el.focus?.({ preventScroll: true }), 0);
}

const pathOf = (url) => { try { return new URL(url, window.location.origin).pathname; } catch (e) { return ''; } };

/**
 * Tombol Back/Forward browser. Dipasang sebagai listener "capture" agar berjalan sebelum
 * penangan Inertia: bila perpindahan masih di halaman yang sama, Inertia dicegah memuat ulang
 * halaman (tab, filter, dan posisi scroll tetap).
 */
export function onPopState(event) {
    const targetPath = event.state?.page?.url ? pathOf(event.state.page.url) : modal.pagePath;
    const samePage = targetPath === modal.pagePath;
    const p = readParam();
    if (!samePage) {
        // Pindah ke halaman lain: biarkan Inertia; modal disinkronkan lagi setelah navigasi.
        modal.stack.splice(0);
        pushes = 0;
        closing = false;
        return;
    }
    if (!modal.stack.length && !p) return; // bukan urusan modal
    event.stopImmediatePropagation();
    if (closing || !p) { finish(); return; }
    const idx = modal.stack.findIndex((e) => same(e, p));
    if (idx >= 0) {
        pushes = Math.max(0, pushes - (modal.stack.length - 1 - idx));
        modal.stack.splice(idx + 1);
    } else {
        if (!modal.stack.length) { returnFocus = null; pushes = 0; fromUrl = false; }
        modal.stack.push(p);
        pushes++;
    }
    loadEntry(modal.stack[modal.stack.length - 1]);
}

// Didaftarkan saat modul dimuat — sebelum createInertiaApp memasang penangan popstate miliknya —
// agar penangan modal selalu berjalan lebih dulu dan bisa mencegah Inertia memuat ulang halaman.
if (typeof window !== 'undefined' && !window.__arahDetailPop) {
    window.__arahDetailPop = true;
    window.addEventListener('popstate', onPopState, true);
}

/** Composable untuk komponen: const { open } = useDetailModal(); */
export function useDetailModal() {
    return { open: openDetail, close: closeDetail, back: backDetail, state: modal };
}
