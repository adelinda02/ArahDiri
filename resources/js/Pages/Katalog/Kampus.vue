<script setup>
import { computed, onMounted, ref } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import CatalogShell from '../../Components/Katalog/CatalogShell.vue';
import StarCard from '../../Components/Katalog/StarCard.vue';
import { tanggal } from '../../lib/format';
import { getCategoryStyle } from '../../config/categoryStyle';
import { openDetail, openPreloaded } from '../../lib/detailModal';

const props = defineProps({ items: Array, total: Number, page: Number, pages: Number, filters: Object, favorites: Object, provinces: Array, statuses: Array, detail: Object, accreditation_date: String });
const shell = ref(null);
const user = computed(() => usePage().props.auth.user);
const fav = (id) => (props.favorites.campus ?? []).includes(id);
// Detail tampil di modal global (lib/detailModal); URL jadi /kampus?kampus=<id>, filter tetap.
const open = (id) => openDetail({ type: 'kampus', id, title: props.items.find((x) => String(x.id) === String(id))?.name });
// Link lama /kampus/<id>: data detail sudah dikirim katalog → langsung tampil di modal yang sama.
const qs = (q) => { const s = new URLSearchParams(q).toString(); return s ? '?' + s : ''; };
onMounted(() => { if (props.detail) openPreloaded('kampus', props.detail.id, props.detail, '/kampus' + qs(shell.value.query())); });
const notice = computed(() => 'Akreditasi menurut Direktori BAN-PT' + (props.accreditation_date ? ` per ${tanggal(props.accreditation_date)}` : ' (belum disinkron)') + '. Selalu cek situs resmi kampus.');
</script>

<template>
    <Head :title="'Katalog Kampus'" />
    <CatalogShell ref="shell" base="/kampus" title="Katalog Kampus" intro="Perguruan tinggi seluruh Indonesia dari katalog PDDikti beserta akreditasinya." :notice="notice" :filters="filters" :total="total" :page="page" :pages="pages">
        <template #filters="{ f, apply }">
            <select v-model="f.provinsi" aria-label="Filter provinsi" @change="apply()"><option :value="null">Semua provinsi</option><option v-for="x in provinces" :key="x" :value="x">{{ x }}</option></select>
            <select v-model="f.status" aria-label="Filter status" @change="apply()"><option :value="null">Semua status</option><option v-for="x in statuses" :key="x" :value="x">{{ x }}</option></select>
        </template>
        <StarCard v-for="it in items" :key="it.id" kind="campus" :id="it.id" :label="it.ownership ? `Kampus · ${it.ownership}` : 'Kampus'" :category="getCategoryStyle('kampus', it.name)" :title="it.name" :sub="[it.ownership, it.city, it.province].filter(Boolean).join(' · ')" :score="it.rating_score > 0 ? 'Akreditasi ' + it.rating_raw : ''" :fav="fav(it.id)" :logged-in="!!user" @detail="open" />
    </CatalogShell>
</template>
