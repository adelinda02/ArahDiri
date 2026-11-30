// Penangan popstate untuk sinkron tab halaman hasil dengan ?tab.
// Didaftarkan saat modul dimuat (sebelum Inertia memasang penangannya, karena semua
// halaman di-import eager di app.js) agar bisa mencegah Inertia memuat ulang halaman
// ketika yang berubah hanya tab di URL yang sama.
let handler = null;

function onPop(event) {
    if (handler) handler(event);
}
if (typeof window !== 'undefined' && !window.__arahTabPop) {
    window.__arahTabPop = true;
    window.addEventListener('popstate', onPop, true);
}

export function setTabPopHandler(fn) { handler = fn; }
export function clearTabPopHandler(fn) { if (handler === fn) handler = null; }
