<script setup>
// Tab pill hasil (Ringkasan/Jurusan/Karier/Kampus) dengan sinkron ?tab dan tombol Back.
import { onBeforeUnmount, onMounted } from 'vue';
import { setTabPopHandler, clearTabPopHandler } from '../../lib/tabHistory';

const props = defineProps({
    tabs: { type: Array, required: true }, // [[value,label], ...]
    modelValue: { type: String, required: true },
});
const emit = defineEmits(['update:modelValue']);

// Nilai internal 'karir' tampil sebagai ?tab=karier.
const toUrl = (v) => (v === 'karir' ? 'karier' : v);
const fromUrl = (v) => (v === 'karier' ? 'karir' : v);
const valid = (v) => props.tabs.some((t) => t[0] === v);

function writeUrl(v, push) {
    const u = new URL(window.location.href);
    u.searchParams.set('tab', toUrl(v));
    const url = u.pathname + u.search + u.hash;
    if (push) window.history.pushState(window.history.state, '', url);
    else window.history.replaceState(window.history.state, '', url);
}

function select(v) {
    if (v === props.modelValue) return;
    emit('update:modelValue', v);
    writeUrl(v, true);
}

const DETAIL_KEYS = ['karier', 'jurusan', 'kampus', 'smk'];
function onPop() {
    const q = new URLSearchParams(window.location.search);
    // Biarkan modal detail yang menangani bila ada parameter detail.
    if (DETAIL_KEYS.some((k) => q.get(k))) return;
    const v = fromUrl(q.get('tab') || 'ringkasan');
    emit('update:modelValue', valid(v) ? v : 'ringkasan');
}
function popHandler(event) {
    const q = new URLSearchParams(window.location.search);
    if (DETAIL_KEYS.some((k) => q.get(k))) return; // urusan modal detail
    event.stopImmediatePropagation(); // cegah Inertia memuat ulang halaman
    onPop();
}

onMounted(() => {
    // Normalkan URL ke tab aktif saat halaman pertama dibuka (tanpa menambah riwayat).
    writeUrl(props.modelValue, false);
    setTabPopHandler(popHandler);
});
onBeforeUnmount(() => clearTabPopHandler(popHandler));
</script>

<template>
    <div class="result-tabs" role="tablist" aria-label="Bagian hasil">
        <button v-for="t in tabs" :key="t[0]" type="button" role="tab" :aria-selected="modelValue === t[0]" class="rt-pill" :class="{ active: modelValue === t[0] }" @click="select(t[0])">{{ t[1] }}</button>
    </div>
</template>
