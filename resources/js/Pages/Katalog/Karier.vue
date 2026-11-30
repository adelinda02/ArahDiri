<script setup>
import { computed, onMounted, ref } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import CatalogShell from '../../Components/Katalog/CatalogShell.vue';
import StarCard from '../../Components/Katalog/StarCard.vue';
import { getCategoryStyle } from '../../config/categoryStyle';
import { openDetail, openPreloaded } from '../../lib/detailModal';

const props = defineProps({ items: Array, total: Number, page: Number, pages: Number, filters: Object, favorites: Object, groups: Object, detail: Object });
const shell = ref(null);
const user = computed(() => usePage().props.auth.user);
const fav = (id) => (props.favorites.career ?? []).includes(id);
const MINAT = { R: 'Realistis', I: 'Investigatif', A: 'Artistik', S: 'Sosial', E: 'Enterprising', C: 'Konvensional' };
// Detail tampil di modal global (lib/detailModal); URL jadi /karier?karier=<id>, filter tetap.
const open = (id) => openDetail({ type: 'karier', id, title: props.items.find((x) => String(x.id) === String(id))?.name });
// Link lama /karier/<id>: data detail sudah dikirim katalog → langsung tampil di modal yang sama.
const qs = (q) => { const s = new URLSearchParams(q).toString(); return s ? '?' + s : ''; };
onMounted(() => { if (props.detail) openPreloaded('karier', props.detail.id, props.detail, '/karier' + qs(shell.value.query())); });
</script>

<template>
    <Head :title="'Katalog Karier'" />
    <CatalogShell ref="shell" base="/karier" title="Katalog Karier & Profesi" intro="Jabatan menurut Klasifikasi Baku Jabatan Indonesia (KBJI) 2026 dari BPS dan Kemnaker." notice="Profil minat jabatan dipadankan dari O*NET 31.0; sebagian padanan masih draf dan belum ditelaah peneliti." :filters="filters" :total="total" :page="page" :pages="pages">
        <template #filters="{ f, apply }">
            <select v-model="f.golongan" aria-label="Filter golongan pokok" @change="apply()"><option :value="null">Semua golongan</option><option v-for="(n, k) in groups" :key="k" :value="k">{{ n }}</option></select>
            <select v-model="f.minat" aria-label="Filter minat utama" @change="apply()"><option :value="null">Semua minat utama</option><option v-for="(n, k) in MINAT" :key="k" :value="k">{{ n }}</option></select>
        </template>
        <StarCard v-for="it in items" :key="it.id" kind="career" :id="it.id" :label="groups?.[String(it.id).charAt(0)] ? `Karier · ${groups[String(it.id).charAt(0)]}` : 'Karier'" :category="getCategoryStyle('karier', it.id)" :title="it.name" :sub="`KBJI ${it.id} · ${it.subgroup_title ?? ''}`" :score="it.holland_code ? 'Kode minat ' + it.holland_code : ''" :fav="fav(it.id)" :logged-in="!!user" @detail="open" />
    </CatalogShell>
</template>
