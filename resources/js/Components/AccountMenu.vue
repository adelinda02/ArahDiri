<script setup>
// Tombol akun di header + menu tarik-turun (hanya tampilan; memakai rute yang sudah ada).
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import LineIcon from './Hasil/LineIcon.vue';
import { initials } from '../lib/format';
import { VIEW_URL } from '../lib/routes';

defineProps({ user: { type: Object, required: true } });

const open = ref(false);
const root = ref(null);
const btn = ref(null);
const items = ref([]);

const IC = {
    user: '<circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/>',
    history: '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/>',
    radar: '<path d="m12 2.5 9 6.5-3.4 10.5H6.4L3 9z"/><path d="m12 7 4.7 3.4-1.8 5.6H9.1l-1.8-5.6z"/>',
    heart: '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z"/>',
    gear: '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1Z"/>',
    help: '<circle cx="12" cy="12" r="9.5"/><path d="M9.2 9a3 3 0 0 1 5.8 1c0 2-3 2.6-3 4.5"/><path d="M12 17.5h.01"/>',
    logout: '<path d="M10 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
    chevron: '<path d="m6 9 6 6 6-6"/>',
};

// Semua tujuan sudah ada. "Pengaturan" membuka jendela Pengaturan di halaman Profil.
const LINKS = [
    ['user', 'Lihat Profil', VIEW_URL.profil],
    ['history', 'Riwayat Tes', VIEW_URL.riwayat],
    ['radar', 'Hasil & Rekomendasi', VIEW_URL.hasil],
    ['heart', 'Favorit', VIEW_URL.favorit],
    ['gear', 'Pengaturan', VIEW_URL.profil + '?buka=pengaturan'],
    ['help', 'Panduan & Bantuan', VIEW_URL.referensi],
];

function focusItem(i) {
    const list = items.value.filter(Boolean);
    if (!list.length) return;
    list[(i + list.length) % list.length].focus();
}
async function show(focusIndex = null) {
    open.value = true;
    if (focusIndex !== null) { await nextTick(); focusItem(focusIndex); }
}
function hide(returnFocus = false) {
    open.value = false;
    if (returnFocus) btn.value?.focus();
}
function toggle() { open.value ? hide() : show(); }

function onButtonKey(e) {
    if (e.key === 'ArrowDown') { e.preventDefault(); show(0); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); show(-1); }
}
function onMenuKey(e) {
    const list = items.value.filter(Boolean);
    const i = list.indexOf(document.activeElement);
    if (e.key === 'ArrowDown') { e.preventDefault(); focusItem(i + 1); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); focusItem(i - 1); }
    else if (e.key === 'Home') { e.preventDefault(); focusItem(0); }
    else if (e.key === 'End') { e.preventDefault(); focusItem(-1); }
    else if (e.key === 'Escape') { e.preventDefault(); hide(true); }
    else if (e.key === 'Tab') { hide(); }
}

function go(href) { hide(); router.visit(href); }
function logout() { hide(); router.post('/keluar'); }

function onDocPointer(e) { if (open.value && root.value && !root.value.contains(e.target)) hide(); }
function onDocKey(e) { if (open.value && e.key === 'Escape') hide(true); }
let offNavigate;
onMounted(() => {
    document.addEventListener('pointerdown', onDocPointer);
    document.addEventListener('keydown', onDocKey);
    offNavigate = router.on('navigate', () => { open.value = false; });
});
onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', onDocPointer);
    document.removeEventListener('keydown', onDocKey);
    offNavigate?.();
});
</script>

<template>
    <div ref="root" class="acct" :class="{ 'is-open': open }">
        <button ref="btn" type="button" class="acct-btn" id="authpill" aria-haspopup="menu" :aria-expanded="open ? 'true' : 'false'" aria-controls="acct-menu" :title="`Menu akun (${user.name})`" @click="toggle" @keydown="onButtonKey">
            <span class="acct-avatar" aria-hidden="true">{{ initials(user.name) }}</span>
            <span class="acct-id">
                <b class="acct-name">{{ user.name }}</b>
                <small class="acct-email">{{ user.email }}</small>
            </span>
            <span class="acct-chev"><LineIcon :paths="IC.chevron" /></span>
        </button>

        <div v-show="open" id="acct-menu" class="acct-menu" role="menu" aria-label="Menu akun" @keydown="onMenuKey">
            <button v-for="(l, i) in LINKS" :key="l[1]" :ref="(el) => (items[i] = el)" type="button" role="menuitem" class="acct-item" tabindex="-1" @click="go(l[2])">
                <LineIcon :paths="IC[l[0]]" /><span>{{ l[1] }}</span>
            </button>
            <div class="acct-sep" role="separator"></div>
            <button :ref="(el) => (items[LINKS.length] = el)" type="button" role="menuitem" class="acct-item acct-item--danger" tabindex="-1" @click="logout">
                <LineIcon :paths="IC.logout" /><span>Keluar</span>
            </button>
        </div>
    </div>
</template>
