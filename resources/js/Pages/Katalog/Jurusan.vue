<script setup>
import { computed, onMounted, ref } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import CatalogShell from '../../Components/Katalog/CatalogShell.vue';
import StarCard from '../../Components/Katalog/StarCard.vue';
import { getCategoryStyle } from '../../config/categoryStyle';
import { openDetail, openPreloaded } from '../../lib/detailModal';

const props = defineProps({ items: Array, total: Number, page: Number, pages: Number, filters: Object, favorites: Object, fields: Array, levels: Array, detail: Object });
const shell = ref(null);
const user = computed(() => usePage().props.auth.user);
const fav = (id) => (props.favorites.program ?? []).includes(String(id));
// Detail tampil di modal global (lib/detailModal); URL jadi /jurusan?jurusan=<id>, filter tetap.
const open = (id) => openDetail({ type: 'jurusan', id, title: props.items.find((x) => String(x.id) === String(id))?.name });
// Link lama /jurusan/<id>: data detail sudah dikirim katalog → langsung tampil di modal yang sama.
const qs = (q) => { const s = new URLSearchParams(q).toString(); return s ? '?' + s : ''; };
onMounted(() => { if (props.detail) openPreloaded('jurusan', props.detail.id, props.detail, '/jurusan' + qs(shell.value.query())); });
</script>

<template>
    <Head :title="'Katalog Jurusan'" />
    <CatalogShell ref="shell" base="/jurusan" title="Katalog Jurusan & Program Studi" intro="Jelajahi program studi dari katalog PDDikti beserta karier KBJI 2026 dan kampus penyelenggaranya." notice="Pemetaan prodi–karier adalah kandidat yang sebagian masih draf. Keselarasan profil bukan peluang diterima atau bukti kecocokan kurikulum." :filters="filters" :total="total" :page="page" :pages="pages">
        <template #filters="{ f, apply }">
            <select v-model="f.bidang" aria-label="Filter bidang" @change="apply()"><option :value="null">Semua bidang</option><option v-for="x in fields" :key="x" :value="x">{{ x }}</option></select>
            <select v-model="f.jenjang" aria-label="Filter jenjang" @change="apply()"><option :value="null">Semua jenjang</option><option v-for="x in levels" :key="x" :value="x">{{ x }}</option></select>
        </template>
        <StarCard v-for="it in items" :key="it.id" kind="program" :id="String(it.id)" :label="it.field ? `Jurusan · ${it.field}` : 'Jurusan'" :category="getCategoryStyle('jurusan', it.field)" :title="it.name" :level="it.level" :sub="`${it.level} · ${it.campus_count} kampus dalam katalog`" :score="it.holland_code ? 'Kode minat ' + it.holland_code : ''" :fav="fav(it.id)" :logged-in="!!user" @detail="open" />
    </CatalogShell>
</template>
