<script setup>
// Wadah modal detail global — dipasang sekali di AppLayout. Isi per jenis ada di
// CareerDetailModal / MajorDetailModal / CampusDetailModal / SmkProgramDetailModal.
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import LineIcon from '../Hasil/LineIcon.vue';
import KatalogIcon from '../KatalogIcon.vue';
import CareerDetailModal from './CareerDetailModal.vue';
import MajorDetailModal from './MajorDetailModal.vue';
import CampusDetailModal from './CampusDetailModal.vue';
import SmkProgramDetailModal from './SmkProgramDetailModal.vue';
import { getCategoryStyle, categoryVars } from '../../config/categoryStyle';
import { modal, entryState, loadEntry, closeDetail, backDetail, syncFromUrl, catalogUrl, TYPE_LABEL } from '../../lib/detailModal';

const page = usePage();
const top = computed(() => modal.stack[modal.stack.length - 1] ?? null);
const st = computed(() => entryState(top.value));
const status = computed(() => st.value?.status ?? 'loading');
const data = computed(() => st.value?.data ?? null);
const isOpen = computed(() => !!top.value);
const BODY = { karier: CareerDetailModal, jurusan: MajorDetailModal, kampus: CampusDetailModal, smk: SmkProgramDetailModal };

const title = computed(() => {
    if (status.value === 'ok' && data.value?.name) return data.value.name;
    if (status.value === 'notfound') return 'Data tidak ditemukan';
    return top.value?.title || 'Memuat detail…';
});

// Ikon pop-up jurusan, karier & kampus. Jurusan: jenjang adalah bagian pertama "meta" (mis. "D3 · Sosial · Kode minat CES").
// Karier: id detail adalah kode KBJI. Kampus: id detail adalah kode PT. SMK: id detail adalah kode program (mis. "1.1").
const catalogIcon = computed(() => {
    const type = top.value?.type;
    if (status.value !== 'ok' || !data.value) return null;
    if (type === 'jurusan') return { type, key: `${data.value.name}|${String(data.value.meta ?? '').split(' · ')[0]}` };
    if (type === 'karier' || type === 'kampus') return { type, key: String(data.value.id) };
    if (type === 'smk') return { type, key: String(data.value.id), cat: getCategoryStyle('smk', data.value.field) };
    return null;
});

// Nama halaman asal untuk tombol "Kembali ke …".
const ORIGIN = {
    hasil: 'hasil', favorit: 'favorit', beranda: 'beranda', riwayat: 'riwayat', profil: 'profil', langkah: 'rencana pengembangan',
    cari: 'pencarian', jurusan: 'katalog jurusan', karier: 'katalog karier', kampus: 'katalog kampus', smk: 'program SMK',
    referensi: 'panduan', landing: 'halaman awal',
};
const originLabel = computed(() => 'Kembali ke ' + (ORIGIN[page.props.view] ?? 'halaman sebelumnya'));
// Tombol katalog tidak perlu bila kita sudah di katalog jenis yang sama.
const CATALOG_VIEW = { karier: 'karier', jurusan: 'jurusan', kampus: 'kampus', smk: 'smk' };
const showCatalog = computed(() => top.value && page.props.view !== CATALOG_VIEW[top.value.type]);
const catalogHref = computed(() => (top.value ? catalogUrl(top.value.type, top.value.id) : '#'));

// Label kecil di bawah judul (poin B4): hanya bila datanya dikirim pemicu.
const badges = computed(() => {
    const c = top.value?.context;
    if (!c) return [];
    const out = [];
    const code = c.code ?? page.props.result?.code ?? null;
    if (c.fit && c.fit.pct != null) {
        const label = c.fit.label === 'Kecocokan minat' ? 'Kecocokan' : c.fit.label;
        out.push({ cls: 'dm-badge--fit dm-tone-' + (c.fit.tone ?? 'good'), text: code ? `${label} dengan ${code}-mu · ${c.fit.pct}%` : `${label} · ${c.fit.pct}%` });
    }
    if (c.fromMajor) out.push({ cls: 'dm-badge--from', text: 'Dari jurusan ' + c.fromMajor });
    return out;
});

// ------------------------------------------------------------ fokus, scroll, keyboard
const dialog = ref(null);
const bodyEl = ref(null);
const titleEl = ref(null);
let savedOverflow = '';
watch(isOpen, async (open) => {
    const html = document.documentElement;
    if (open) {
        savedOverflow = html.style.overflow;
        html.style.overflow = 'hidden';
        html.classList.add('dm-lock');
        await nextTick();
        titleEl.value?.focus({ preventScroll: true });
    } else {
        html.style.overflow = savedOverflow;
        html.classList.remove('dm-lock');
    }
});
// Ganti isi (detail terkait / Kembali): gulir isi ke atas dan fokus ke judul.
watch(() => top.value && top.value.type + ':' + top.value.id, async (k) => {
    if (!k) return;
    await nextTick();
    if (bodyEl.value) bodyEl.value.scrollTop = 0;
    if (!dialog.value?.contains(document.activeElement)) titleEl.value?.focus({ preventScroll: true });
    else if (document.activeElement !== titleEl.value) titleEl.value?.focus({ preventScroll: true });
});

function focusables() {
    return [...(dialog.value?.querySelectorAll('a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])') ?? [])].filter((el) => el.offsetParent !== null || el === document.activeElement);
}
// Esc ditangani di tingkat dokumen supaya tetap bekerja walau fokus belum di dalam modal.
function onDocKey(e) {
    if (isOpen.value && e.key === 'Escape') { e.preventDefault(); closeDetail(); }
}
function onKey(e) {
    if (e.key !== 'Tab') return;
    const list = focusables();
    if (!list.length) return;
    const first = list[0];
    const last = list[list.length - 1];
    if (e.shiftKey && (document.activeElement === first || document.activeElement === titleEl.value)) { e.preventDefault(); last.focus(); }
    else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
}

function retry() { if (top.value) loadEntry(top.value, true); }
function pathOf(url) { try { return new URL(url, window.location.origin).pathname; } catch (e) { return ''; } }

let offNavigate;
onMounted(() => {
    modal.version = page.version ?? null;
    modal.pagePath = pathOf(page.url);
    document.addEventListener('keydown', onDocKey);
    offNavigate = router.on('navigate', (ev) => {
        const p = ev.detail?.page ?? page;
        modal.version = p.version ?? modal.version;
        modal.pagePath = pathOf(p.url);
        syncFromUrl();
    });
    syncFromUrl();
});
onBeforeUnmount(() => {
    document.removeEventListener('keydown', onDocKey);
    offNavigate?.();
    document.documentElement.classList.remove('dm-lock');
});
</script>

<template>
    <Teleport to="body">
        <div v-if="isOpen" class="dm-backdrop" @click.self="closeDetail">
            <div ref="dialog" class="dm-dialog" role="dialog" aria-modal="true" aria-labelledby="dm-title" @keydown="onKey">
                <header class="dm-head">
                    <div class="dm-head-row">
                        <button v-if="modal.stack.length > 1" type="button" class="dm-back" @click="backDetail">
                            <LineIcon paths='<path d="M19 12H5"/><path d="m12 19-7-7 7-7"/>' />Kembali
                        </button>
                        <button type="button" class="dm-close" aria-label="Tutup detail" @click="closeDetail">
                            <LineIcon paths='<path d="M18 6 6 18"/><path d="m6 6 12 12"/>' />
                        </button>
                    </div>
                    <div class="dm-head-main">
                        <KatalogIcon v-if="catalogIcon" :type="catalogIcon.type" :lookup-key="catalogIcon.key" :size="96">
                            <span v-if="catalogIcon.cat" class="star-title-icon is-cat" :style="categoryVars(catalogIcon.cat)"><LineIcon :paths="catalogIcon.cat.icon" /></span>
                        </KatalogIcon>
                        <div class="dm-head-text">
                            <span class="dm-kind">Detail {{ TYPE_LABEL[top.type] }}</span>
                            <h2 id="dm-title" ref="titleEl" class="dm-title" tabindex="-1">{{ title }}</h2>
                            <p v-if="status === 'ok' && data?.meta" class="dm-meta">{{ data.meta }}</p>
                            <div v-if="badges.length" class="dm-badges">
                                <span v-for="b in badges" :key="b.text" class="dm-badge" :class="b.cls">{{ b.text }}</span>
                            </div>
                        </div>
                    </div>
                </header>

                <div ref="bodyEl" class="dm-body" :aria-busy="status === 'loading' ? 'true' : 'false'">
                    <div v-if="status === 'loading'" class="dm-skeleton" aria-label="Memuat detail">
                        <span class="dm-sk dm-sk--line" style="width:55%"></span>
                        <span class="dm-sk dm-sk--pill"></span>
                        <span class="dm-sk dm-sk--line" style="width:30%;margin-top:18px"></span>
                        <span class="dm-sk dm-sk--line"></span>
                        <span class="dm-sk dm-sk--line"></span>
                        <span class="dm-sk dm-sk--line" style="width:70%"></span>
                        <span class="dm-sk dm-sk--line" style="width:30%;margin-top:18px"></span>
                        <span v-for="i in 3" :key="i" class="dm-sk dm-sk--bar"></span>
                    </div>
                    <div v-else-if="status === 'error'" class="dm-state" role="alert">
                        <p>Detail belum bisa dimuat. Coba lagi.</p>
                        <button type="button" class="dm-btn dm-btn--primary" @click="retry">Coba lagi</button>
                    </div>
                    <div v-else-if="status === 'notfound'" class="dm-state" role="alert">
                        <p>Data tidak ditemukan.</p>
                    </div>
                    <component :is="BODY[top.type]" v-else :data="data" />
                </div>

                <footer class="dm-foot">
                    <Link v-if="showCatalog && status !== 'notfound'" :href="catalogHref" class="dm-btn dm-btn--secondary">
                        Buka di katalog {{ TYPE_LABEL[top.type] }}
                        <LineIcon paths='<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>' />
                    </Link>
                    <button type="button" class="dm-btn dm-btn--primary" @click="closeDetail">{{ status === 'notfound' ? 'Tutup' : originLabel }}</button>
                </footer>
            </div>
        </div>
    </Teleport>
</template>
