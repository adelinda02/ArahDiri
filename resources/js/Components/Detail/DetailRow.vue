<script setup>
// Baris item terkait di dalam modal detail. Tombolnya mengganti isi modal (bukan pindah halaman).
import { openDetail, TYPE_LABEL } from '../../lib/detailModal';
import KatalogIcon from '../KatalogIcon.vue';
const props = defineProps({ title: String, sub: String, type: String, id: [String, Number] });
const open = () => openDetail({ type: props.type, id: props.id, title: props.title });
</script>

<template>
    <li class="dm-row">
        <KatalogIcon v-if="type === 'kampus'" type="kampus" :lookup-key="String(id ?? '')" :size="32" />
        <div class="dm-row-text"><b>{{ title }}</b><small v-if="sub">{{ sub }}</small></div>
        <button v-if="type && id" type="button" class="dm-row-btn" :aria-label="`Lihat detail ${TYPE_LABEL[type]} ${title}`" @click="open">Lihat detail</button>
    </li>
</template>
