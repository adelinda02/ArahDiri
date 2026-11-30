<script setup>
// Peta 6 dimensi minat — heksagon SVG murni, animasi sekali saat masuk layar.
// Tanpa library chart, tanpa tombol putar ulang.
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { ORDER, DIM } from '../../lib/riasec';

const props = defineProps({
    norm: { type: Object, required: true },
    raw: { type: Object, default: () => ({}) },
    max: { type: Object, default: () => ({}) },
    code: { type: String, default: 'RIASEC' },
});

const CX = 150, CY = 150, R_MAX = 92, LR = 120;
const angle = (i) => ((i * 60 - 90) * Math.PI) / 180;
const pt = (i, r) => [CX + r * Math.cos(angle(i)), CY + r * Math.sin(angle(i))];
const f = (n) => n.toFixed(1);

const pctOf = (t) => Math.round((props.norm[t] ?? 0) * 100);
const valOf = (t) => Math.max(0, Math.min(1, props.norm[t] ?? 0));

// Cincin grid (4) + jari-jari sumbu (6).
const rings = [0.25, 0.5, 0.75, 1].map((k) => ORDER.map((_, i) => pt(i, R_MAX * k).map(f).join(',')).join(' '));
const spokes = ORDER.map((_, i) => { const p = pt(i, R_MAX); return { x2: f(p[0]), y2: f(p[1]) }; });

// Label "{huruf} {persen}" di luar heksagon, warna aksen RIASEC.
const labels = ORDER.map((t, i) => {
    const p = pt(i, LR);
    const anchor = i === 0 || i === 3 ? 'middle' : i < 3 ? 'start' : 'end';
    const dy = i === 0 ? -4 : i === 3 ? 14 : 4;
    return { t, x: f(p[0]), y: f(p[1] + dy), anchor, color: `var(--ri-${t}-accent)` };
});

// Animasi: progres 0..1 menggerakkan ujung skor dari pusat ke nilai akhir.
const progress = ref(0);
const vertices = computed(() => ORDER.map((t, i) => pt(i, R_MAX * valOf(t) * progress.value)));
const areaPoints = computed(() => vertices.value.map((p) => p.map(f).join(',')).join(' '));
const dots = computed(() => vertices.value.map((p, i) => ({ x: f(p[0]), y: f(p[1]), color: `var(--ri-${ORDER[i]}-accent)` })));

const ariaLabel = computed(() => `Peta 6 dimensi minat, kode ${props.code}. ` + ORDER.map((t) => `${DIM[t].name} ${pctOf(t)} persen`).join(', ') + '.');

const root = ref(null);
let io = null;
function animateTo(target) {
    const reduce = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
    if (reduce) { progress.value = target; return; }
    const dur = 600, t0 = performance.now();
    const step = (now) => {
        const k = Math.min(1, (now - t0) / dur);
        progress.value = target * (1 - Math.pow(1 - k, 3)); // ease-out cubic
        if (k < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
}
onMounted(() => {
    if (!('IntersectionObserver' in window)) { animateTo(1); return; }
    io = new IntersectionObserver((entries) => {
        if (entries.some((e) => e.isIntersecting)) { animateTo(1); io.disconnect(); io = null; }
    }, { threshold: 0.4 });
    io.observe(root.value);
});
onBeforeUnmount(() => io?.disconnect());
</script>

<template>
    <div ref="root" class="riasec-radar">
        <svg viewBox="0 0 300 300" role="img" :aria-label="ariaLabel" class="riasec-radar-svg">
            <polygon v-for="(g, k) in rings" :key="'g' + k" :points="g" fill="none" class="rr-grid" />
            <line v-for="(s, k) in spokes" :key="'s' + k" :x1="CX" :y1="CY" :x2="s.x2" :y2="s.y2" class="rr-grid" />
            <polygon :points="areaPoints" fill="rgba(29, 112, 184, 0.18)" stroke="#1D70B8" stroke-width="1.5" stroke-linejoin="round" />
            <circle v-for="(d, k) in dots" :key="'d' + k" :cx="d.x" :cy="d.y" r="4" :style="{ fill: d.color }" stroke="#fff" stroke-width="1.5" />
            <text v-for="l in labels" :key="l.t" :x="l.x" :y="l.y" :text-anchor="l.anchor" :style="{ fill: l.color }" class="rr-label">{{ l.t }} {{ pctOf(l.t) }}</text>
        </svg>
        <table class="pf-sr">
            <caption>Skor 6 dimensi minat RIASEC</caption>
            <thead><tr><th>Dimensi</th><th>Persentase</th><th>Skor</th></tr></thead>
            <tbody>
                <tr v-for="t in ORDER" :key="t"><th scope="row">{{ DIM[t].name }}</th><td>{{ pctOf(t) }}%</td><td>{{ raw[t] ?? '-' }}<template v-if="max[t]">/{{ max[t] }}</template></td></tr>
            </tbody>
        </table>
    </div>
</template>
