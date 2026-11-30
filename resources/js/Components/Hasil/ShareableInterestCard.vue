<script setup>
// Isi "Kartu minat" untuk pratinjau di layar. Versi PNG untuk unduhan digambar
// ulang di kanvas (lib/interestCardCanvas) agar tanpa dependensi tambahan.
// Kartu selalu versi biru/terang, apa pun mode tampilan.
import { RIASEC_COLORS } from '../../lib/riasec';

defineProps({
    nickname: { type: String, required: true },
    name: { type: String, default: '' },
    level: { type: String, default: '' },
    order: { type: Array, required: true }, // 3 huruf teratas
    description: { type: String, default: '' },
    code: { type: String, default: '' },
    rec: { type: Object, default: null }, // { label, pct }
});
</script>

<template>
    <div class="sic">
        <span class="sic-orb sic-orb--1" aria-hidden="true"></span>
        <span class="sic-orb sic-orb--2" aria-hidden="true"></span>
        <div class="sic-inner">
            <span class="sic-label">KARTU MINAT ARAHDIRI</span>
            <h3 class="sic-nick">{{ nickname }}</h3>
            <p class="sic-person">{{ [name, level].filter(Boolean).join(' · ') }}</p>
            <div class="sic-tiles">
                <span v-for="t in order.slice(0, 3)" :key="t" class="sic-tile" :style="{ background: RIASEC_COLORS[t].tile, color: RIASEC_COLORS[t].ink }">{{ t }}</span>
            </div>
            <p class="sic-desc">{{ description }}</p>
            <div v-if="rec" class="sic-rec">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 10-10-5-10 5 10 5 10-5Z" /><path d="M6 12v5c3.5 2.7 8.5 2.7 12 0v-5" /></svg>
                <span>Cocok: <b>{{ rec.label }}</b> · {{ rec.pct }}%</span>
            </div>
            <span class="sic-foot">arahdiri.biz.id</span>
        </div>
    </div>
</template>
