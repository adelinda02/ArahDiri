<script>
// Manifest ikon katalog ({ kunci: "berkas.svg" }): tiap jenis dimuat sekali, saat pertama dibutuhkan.
//   jurusan: kunci "Nama Jurusan|Jenjang"   karier: kunci = kode KBJI   kampus: kunci = kode PT (id kampus)
//   smk: kunci = kode program (field code, mis. "1.1")
import { shallowReactive } from 'vue';

const SOURCES = {
    jurusan: { base: '/ikon-jurusan/', fallback: 'majors' },
    karier: { base: '/ikon-karier/', fallback: 'careers' },
    kampus: { base: '/ikon-kampus/', fallback: 'campuses' },
    smk: { base: '/ikon-smk/', fallback: 'majors' }, // pemakai mengirim ikon bidang lama lewat slot
};
const manifests = shallowReactive({}); // belum ada = sedang dimuat
const requests = {};
function loadManifest(type) {
    requests[type] ??= fetch(SOURCES[type].base + 'manifest.json', { credentials: 'same-origin' })
        .then((r) => (r.ok ? r.json() : Promise.reject(new Error('HTTP ' + r.status))))
        .then((data) => { manifests[type] = data ?? {}; })
        .catch(() => { manifests[type] = {}; }); // gagal → memakai ikon lama
}
</script>

<script setup>
// Ikon katalog (file SVG statis). Slot bawaan = ikon lama, dipakai bila ikon baru tidak tersedia.
import { computed, ref, watch } from 'vue';
import LineIcon from './Hasil/LineIcon.vue';
import { KIND_ICON } from '../lib/format';

const props = defineProps({
    type: { type: String, required: true, validator: (v) => Object.hasOwn(SOURCES, v) },
    lookupKey: { type: String, default: '' },
    size: { type: Number, default: 80 },
});
watch(() => props.type, loadManifest, { immediate: true });

const src = computed(() => {
    const m = manifests[props.type];
    return m && Object.hasOwn(m, props.lookupKey) ? SOURCES[props.type].base + m[props.lookupKey] : null;
});
const loaded = ref(false);
const failed = ref(false);
watch(src, () => { loaded.value = false; failed.value = false; });
const fallback = computed(() => manifests[props.type] !== undefined && (!src.value || failed.value));
</script>

<template>
    <span class="katalog-icon" :class="['katalog-icon--' + type, { 'is-fallback': fallback, 'is-loading': !fallback && !loaded }]" :style="{ '--ki-size': size + 'px' }">
        <slot v-if="fallback">
            <span :class="type === 'kampus' ? 'ki-fallback' : 'star-title-icon'"><LineIcon :paths="KIND_ICON[SOURCES[type].fallback]" /></span>
        </slot>
        <img v-else-if="src" :key="src" :src="src" alt="" :width="size" :height="size" loading="lazy" decoding="async" @load="loaded = true" @error="failed = true">
    </span>
</template>
