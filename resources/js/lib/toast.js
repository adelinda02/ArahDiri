// Toast v14: satu elemen #toast, tampil ~4,5 detik, bisa ditutup.
let timer;

function dismiss() {
    const t = document.getElementById('toast');
    if (!t) return;
    t.classList.remove('show');
    clearTimeout(timer);
}

export function toast(msg) {
    const t = document.getElementById('toast');
    if (!t || !msg) return;
    t.replaceChildren();

    const text = document.createElement('span');
    text.className = 'toast-msg';
    text.textContent = msg;

    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'toast-close';
    btn.setAttribute('aria-label', 'Tutup notifikasi');
    btn.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>';
    btn.addEventListener('click', (e) => { e.stopPropagation(); dismiss(); });

    t.append(text, btn);
    const header = document.querySelector('.top, header.top, .admin-app .top');
    const top = Math.round((header ? header.getBoundingClientRect().bottom : 76) + 10);
    t.style.top = top + 'px';
    t.classList.add('show');
    clearTimeout(timer);
    timer = setTimeout(dismiss, 4500);
}

export function dismissToast() {
    dismiss();
}
