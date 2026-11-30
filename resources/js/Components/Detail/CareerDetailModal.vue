<script setup>
// Isi modal detail karier (data dari endpoint katalog /karier/{kode}).
import DetailRow from './DetailRow.vue';
import RiasecBars from './RiasecBars.vue';
defineProps({ data: { type: Object, required: true } });
</script>

<template>
    <div class="dm-content">
        <p v-if="data.official" class="dm-small">Nama resmi: {{ data.official }}</p>
        <p v-if="data.status" class="dm-notice">{{ data.status }}</p>
        <template v-if="data.description">
            <h3>Uraian tugas</h3>
            <p class="dm-text">{{ data.description }}</p>
        </template>
        <template v-if="data.riasec">
            <h3>Profil minat</h3>
            <RiasecBars :v="data.riasec" />
        </template>
        <template v-if="data.skills?.length">
            <h3>Skill terkait</h3>
            <p v-for="k in data.skills" :key="k.title" class="dm-text"><b>{{ k.title }}</b><template v-if="k.body"><br>{{ k.body }}</template></p>
        </template>
        <template v-if="data.programs?.length">
            <h3>Program studi terkait</h3>
            <ul class="dm-rows"><DetailRow v-for="p in data.programs" :key="p.id" type="jurusan" :id="p.id" :title="p.title" :sub="p.sub" /></ul>
        </template>
        <template v-if="data.smk?.length">
            <h3>Program keahlian SMK terkait</h3>
            <ul class="dm-rows"><DetailRow v-for="p in data.smk" :key="p.id" type="smk" :id="p.id" :title="p.title" :sub="p.sub" /></ul>
        </template>
        <p v-if="data.page" class="dm-small">Sumber: {{ data.page }}</p>
    </div>
</template>
