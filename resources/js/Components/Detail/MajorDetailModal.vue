<script setup>
// Isi modal detail jurusan/prodi (data dari endpoint katalog /jurusan/{id}).
import DetailRow from './DetailRow.vue';
import RiasecBars from './RiasecBars.vue';
defineProps({ data: { type: Object, required: true } });
</script>

<template>
    <div class="dm-content">
        <p v-if="data.description" class="dm-text">{{ data.description }}</p>
        <p class="dm-notice">Pemetaan kandidat; sebagian masih draf. Gunakan untuk eksplorasi awal.</p>
        <template v-if="data.riasec">
            <h3>Profil minat prodi</h3>
            <RiasecBars :v="data.riasec" />
        </template>
        <template v-if="data.careers?.length">
            <h3>Karier terkait (KBJI 2026)</h3>
            <ul class="dm-rows"><DetailRow v-for="c in data.careers" :key="c.id" type="karier" :id="c.id" :title="c.title" :sub="c.sub" /></ul>
        </template>
        <template v-if="data.campuses?.length">
            <h3>Kampus penyelenggara ({{ data.campus_total }})</h3>
            <p v-if="data.campus_total > data.campuses.length" class="dm-small">Ditampilkan {{ data.campuses.length }} kampus dengan akreditasi prodi tertinggi.</p>
            <ul class="dm-rows"><DetailRow v-for="c in data.campuses" :key="c.id" type="kampus" :id="c.id" :title="c.title" :sub="c.sub" /></ul>
        </template>
    </div>
</template>
