<script setup>
// Modal "Kartu minatku": pilih rasio Story/Feed, pratinjau, unduh PNG, bagikan.
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import ShareableInterestCard from './ShareableInterestCard.vue';
import { drawInterestCard, ensureFonts, SIZES } from '../../lib/interestCardCanvas';
import { toast } from '../../lib/toast';

const props = defineProps({
    open: { type: Boolean, default: false },
    nickname: { type: String, required: true },
    name: { type: String, default: '' },
    level: { type: String, default: '' },
    order: { type: Array, required: true },
    description: { type: String, default: '' },
    code: { type: String, default: '' },
    rec: { type: Object, default: null },
});
const emit = defineEmits(['close']);

const format = ref('story');
const fileName = computed(() => `kartu-minat-arahdiri-${(props.code || 'riasec').toLowerCase()}.png`);
const sizeText = computed(() => {
    const s = SIZES[format.value];
    return `${s.w} × ${s.h} px · ${fileName.value}`;
});
const shareText = computed(() => `Aku ${props.nickname} (${props.code}) di ArahDiri! Cari tahu tipemu di arahdiri.biz.id`);

const dialog = ref(null);
const titleEl = ref(null);
let trigger = null;
let savedOverflow = '';

async function renderCanvas() {
    await ensureFonts();
    const canvas = document.createElement('canvas');
    drawInterestCard(canvas, { nickname: props.nickname, name: props.name, level: props.level, order: props.order, description: props.description, rec: props.rec }, format.value);
    return canvas;
}
function toBlob(canvas) {
    return new Promise((resolve) => canvas.toBlob((b) => resolve(b), 'image/png'));
}

const busy = ref(false);
async function download() {
    if (busy.value) return;
    busy.value = true;
    try {
        const canvas = await renderCanvas();
        const blob = await toBlob(canvas);
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = fileName.value;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(() => URL.revokeObjectURL(url), 1000);
        toast('Gambar diunduh');
    } catch (e) {
        toast('Gagal membuat gambar. Coba lagi.');
    } finally { busy.value = false; }
}

async function share() {
    if (busy.value) return;
    busy.value = true;
    try {
        const canvas = await renderCanvas();
        const blob = await toBlob(canvas);
        const file = new File([blob], fileName.value, { type: 'image/png' });
        const url = 'https://arahdiri.biz.id';
        if (navigator.canShare && navigator.canShare({ files: [file] })) {
            await navigator.share({ files: [file], text: shareText.value });
            return;
        }
        if (navigator.share) {
            await navigator.share({ title: 'Kartu minat ArahDiri', text: shareText.value, url });
            return;
        }
        await navigator.clipboard.writeText(shareText.value);
        toast('Tautan disalin');
    } catch (e) { /* dibatalkan pengguna */ } finally { busy.value = false; }
}

// Fokus, kunci scroll, Esc, focus trap.
function focusables() {
    return [...(dialog.value?.querySelectorAll('button:not([disabled]), [tabindex]:not([tabindex="-1"])') ?? [])].filter((el) => el.offsetParent !== null);
}
function onKey(e) {
    if (e.key === 'Escape') { e.preventDefault(); emit('close'); return; }
    if (e.key !== 'Tab') return;
    const list = focusables();
    if (!list.length) return;
    const first = list[0], last = list[list.length - 1];
    if (e.shiftKey && (document.activeElement === first || document.activeElement === titleEl.value)) { e.preventDefault(); last.focus(); }
    else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
}
watch(() => props.open, async (open) => {
    const html = document.documentElement;
    if (open) {
        trigger = document.activeElement;
        savedOverflow = html.style.overflow;
        html.style.overflow = 'hidden';
        await nextTick();
        titleEl.value?.focus({ preventScroll: true });
    } else {
        html.style.overflow = savedOverflow;
        if (trigger && document.contains(trigger)) setTimeout(() => trigger.focus?.({ preventScroll: true }), 0);
    }
});
onBeforeUnmount(() => { document.documentElement.style.overflow = savedOverflow; });
</script>

<template>
    <Teleport to="body">
        <div v-if="open" class="icm-backdrop" @click.self="emit('close')">
            <div ref="dialog" class="icm-dialog" role="dialog" aria-modal="true" aria-labelledby="icm-title" @keydown="onKey">
                <header class="icm-head">
                    <h2 id="icm-title" ref="titleEl" tabindex="-1" class="icm-title">Kartu minatku</h2>
                    <button type="button" class="icm-close" aria-label="Tutup" @click="emit('close')">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12" /></svg>
                    </button>
                </header>

                <div class="icm-seg" role="tablist" aria-label="Ukuran kartu">
                    <button type="button" role="tab" :aria-selected="format === 'story'" class="icm-seg-btn" :class="{ active: format === 'story' }" @click="format = 'story'">Story 9:16</button>
                    <button type="button" role="tab" :aria-selected="format === 'feed'" class="icm-seg-btn" :class="{ active: format === 'feed' }" @click="format = 'feed'">Feed 1:1</button>
                </div>

                <div class="icm-preview">
                    <div class="icm-frame" :class="'icm-frame--' + format">
                        <ShareableInterestCard :nickname="nickname" :name="name" :level="level" :order="order" :description="description" :code="code" :rec="rec" />
                    </div>
                </div>
                <p class="icm-size">{{ sizeText }}</p>

                <div class="icm-actions">
                    <button type="button" class="icm-btn icm-btn--primary" :disabled="busy" @click="download">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3" /></svg>
                        Unduh gambar
                    </button>
                    <button type="button" class="icm-btn icm-btn--ghost" :disabled="busy" @click="share">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3" /><circle cx="6" cy="12" r="3" /><circle cx="18" cy="19" r="3" /><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4" /></svg>
                        Bagikan
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>
