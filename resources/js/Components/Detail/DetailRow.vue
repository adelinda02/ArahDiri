<script setup>
// Baris item terkait di dalam modal detail. Tombolnya mengganti isi modal (bukan pindah halaman).
import { openDetail, TYPE_LABEL } from '../../lib/detailModal';
import KatalogIcon from '../KatalogIcon.vue';
import { computed } from 'vue';
const props = defineProps({ title: String, sub: String, type: String, id: [String, Number] });
// Ikon katalog per baris. Jurusan: judul "Nama (Jenjang)" atau judul + sub berisi jenjang.
const ICON_TYPES = ['jurusan', 'karier', 'kampus', 'smk'];
const iconKey = computed(() => {
    if (props.type !== 'jurusan') return String(props.id ?? '');
    const m = /^(.*) \(([^()]+)\)$/.exec(String(props.title ?? ''));
    return m ? `${m[1]}|${m[2]}` : `${props.title}|${props.sub ?? ''}`;
});
const open = () => openDetail({ type: props.type, id: props.id, title: props.title });
</script>

<template>
    <li class="dm-row">
        <KatalogIcon v-if="ICON_TYPES.includes(type)" :type="type" :lookup-key="iconKey" :size="32" />
        <div class="dm-row-text"><b>{{ title }}</b><small v-if="sub">{{ sub }}</small></div>
        <button v-if="type && id" type="button" class="dm-row-btn" :aria-label="`Lihat detail ${TYPE_LABEL[type]} ${title}`" @click="open">Lihat detail</button>
    </li>
</template>
