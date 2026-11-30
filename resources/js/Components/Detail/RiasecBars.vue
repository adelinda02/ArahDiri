<script setup>
// Profil minat (bar) di modal detail, diurutkan dari yang terkuat.
import { computed } from 'vue';
const props = defineProps({ v: Object });
const NAMA = { R: 'Realistis', I: 'Investigatif', A: 'Artistik', S: 'Sosial', E: 'Enterprising', C: 'Konvensional' };
const rows = computed(() => Object.entries(props.v ?? {}).map(([t, x]) => ({ t, name: NAMA[t] ?? t, pct: Math.round((x ?? 0) * 100) })).sort((a, b) => b.pct - a.pct));
</script>

<template>
    <ul v-if="rows.length" class="dm-bars">
        <li v-for="r in rows" :key="r.t">
            <span class="dm-bar-name">{{ r.name }}</span>
            <span class="dm-bar-track" aria-hidden="true"><i :style="{ width: r.pct + '%' }"></i></span>
            <b class="dm-bar-pct">{{ r.pct }}%</b>
        </li>
    </ul>
</template>
