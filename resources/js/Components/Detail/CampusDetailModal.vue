<script setup>
// Isi modal detail kampus (data dari endpoint katalog /kampus/{kodePT}).
import DetailRow from './DetailRow.vue';
import { tanggal, siteUrl } from '../../lib/format';
defineProps({ data: { type: Object, required: true } });
</script>

<template>
    <div class="dm-content">
        <p class="dm-text">
            Akreditasi institusi:
            <b>{{ data.accreditation ? data.accreditation.rating + (data.accreditation.active ? '' : ' (tidak berlaku)') : 'belum ada data' }}</b>
            <template v-if="data.accreditation?.expires_at"> · berlaku s.d. {{ tanggal(data.accreditation.expires_at) }}</template>
            <template v-if="data.accreditation?.decree_no"><br><small>SK {{ data.accreditation.decree_no }}</small></template>
        </p>
        <p class="dm-notice">Akreditasi menurut Direktori BAN-PT. Selalu cek situs resmi kampus.</p>
        <p v-if="data.website" class="dm-text"><a :href="siteUrl(data.website)" target="_blank" rel="noopener" class="dm-ext">Situs resmi kampus ↗</a></p>
        <template v-if="data.programs?.length">
            <h3>Program studi ({{ data.programs.length }})</h3>
            <ul class="dm-rows"><DetailRow v-for="(p, i) in data.programs" :key="i" type="jurusan" :id="p.id" :title="p.title" :sub="p.sub" /></ul>
        </template>
    </div>
</template>
