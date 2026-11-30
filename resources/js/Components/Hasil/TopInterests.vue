<script setup>
// Kartu "Tiga minat terkuatmu": tile huruf, bar mengisi saat tampil, deskripsi,
// dan catatan tie-break hanya saat ada persentase sama di 3 teratas.
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { DIM, RIASEC_BLURB } from '../../lib/riasec';

const props = defineProps({
    order: { type: Array, required: true }, // sudah ter-sort (tie-break)
    norm: { type: Object, required: true },
    raw: { type: Object, default: () => ({}) },
});

const pctOf = (t) => Math.round((props.norm[t] ?? 0) * 100);
const top3 = computed(() => props.order.slice(0, 3));
const rows = computed(() => top3.value.map((t) => ({
    t, name: DIM[t].name, pct: pctOf(t), blurb: RIASEC_BLURB[t],
    tile: `var(--ri-${t}-tile)`, ink: `var(--ri-${t}-ink)`, accent: `var(--ri-${t}-accent)`,
})));

// Catatan tie-break: muncul hanya bila ada dua huruf teratas dengan persen sama.
const tieNote = computed(() => {
    const [a, b, c] = top3.value;
    const pairs = [[a, b], [b, c]].filter(([x, y]) => x && y && pctOf(x) === pctOf(y));
    if (!pairs.length) return '';
    const [x, y] = pairs[0];
    return `${x} dan ${y} sama-sama ${pctOf(x)}%. ${x} di urutan pertama karena skor mentahnya lebih tinggi.`;
});

const shown = ref(false);
const root = ref(null);
let io = null;
onMounted(() => {
    if (!('IntersectionObserver' in window)) { shown.value = true; return; }
    io = new IntersectionObserver((entries) => {
        if (entries.some((e) => e.isIntersecting)) { shown.value = true; io.disconnect(); io = null; }
    }, { threshold: 0.3 });
    io.observe(root.value);
});
onBeforeUnmount(() => io?.disconnect());
</script>

<template>
    <div ref="root" class="top-interests">
        <ul class="ti-list">
            <li v-for="r in rows" :key="r.t" class="ti-row">
                <span class="ti-tile" :style="{ background: r.tile, color: r.ink }">{{ r.t }}</span>
                <div class="ti-main">
                    <div class="ti-head"><b class="ti-name">{{ r.name }}</b><span class="ti-pct">{{ r.pct }}%</span></div>
                    <div class="ti-track"><i :style="{ width: (shown ? r.pct : 0) + '%', background: r.accent }"></i></div>
                    <p class="ti-blurb">{{ r.blurb }}</p>
                </div>
            </li>
        </ul>
        <p v-if="tieNote" class="ti-note">{{ tieNote }}</p>
    </div>
</template>
