<script setup>
// Isi modal detail program keahlian SMK (data dari endpoint katalog /program-smk).
import DetailRow from './DetailRow.vue';
defineProps({ data: { type: Object, required: true } });
</script>

<template>
    <div class="dm-content">
        <p class="dm-text">Program {{ data.id }} · Bidang {{ data.field }}<template v-if="data.holland"> · Kode minat {{ data.holland }}</template></p>
        <p class="dm-notice">Nama program bisa berbeda di tiap sekolah. Referensi pekerjaan lulusan dipadankan ke KBJI 2026 dan masih draf.</p>
        <template v-if="data.concentrations?.length">
            <h3>Konsentrasi keahlian</h3>
            <ul class="dm-list"><li v-for="c in data.concentrations" :key="c">{{ c }}</li></ul>
        </template>
        <template v-if="data.careers?.length">
            <h3>Referensi pekerjaan</h3>
            <ul class="dm-rows"><DetailRow v-for="c in data.careers" :key="c.id" type="karier" :id="c.id" :title="c.title" :sub="'KBJI ' + c.id" /></ul>
        </template>
    </div>
</template>
