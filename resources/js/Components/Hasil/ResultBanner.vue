<script setup>
// Banner hasil: ikon kompas, tanggal tes, julukan, 3 tile kode minat, dua tombol.
import { RIASEC_COLORS } from '../../lib/riasec';
import { tanggal } from '../../lib/format';

defineProps({
    nickname: { type: String, required: true },
    order: { type: Array, required: true }, // 3 huruf teratas (ter-sort)
    date: { type: String, default: '' }, // ISO completed_at
});
defineEmits(['card', 'restart']);
</script>

<template>
    <section class="result-banner" aria-label="Ringkasan hasil tes minat">
        <span class="rb-orb rb-orb--1" aria-hidden="true"></span>
        <span class="rb-orb rb-orb--2" aria-hidden="true"></span>

        <div class="rb-mascot" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="38" height="38" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9.5" /><polygon points="16.5 7.5 13.8 13.8 7.5 16.5 10.2 10.2" /></svg>
        </div>

        <div class="rb-main">
            <p class="rb-eyebrow">Hasil tes minat<template v-if="date"> · {{ tanggal(date) }}</template></p>
            <h1 class="rb-nick">Kamu {{ nickname }}</h1>
            <div class="rb-tiles">
                <span v-for="t in order.slice(0, 3)" :key="t" class="rb-tile" :style="{ background: RIASEC_COLORS[t].tile, color: RIASEC_COLORS[t].ink }">{{ t }}</span>
            </div>
        </div>

        <div class="rb-actions">
            <button type="button" class="rb-btn rb-btn--solid" @click="$emit('card')">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2" /><circle cx="8.5" cy="11" r="2" /><path d="M6 16c.6-1.5 1.8-2.3 2.5-2.3S10.4 14.5 11 16M14 9h4M14 12.5h4M14 16h2.5" /></svg>
                Kartu minatku
            </button>
            <button type="button" class="rb-btn rb-btn--ghost" @click="$emit('restart')">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 2.6-6.4L3 8M3 3v5h5" /></svg>
                Ulangi tes
            </button>
        </div>
    </section>
</template>
