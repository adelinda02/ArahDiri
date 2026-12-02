<script setup>
// Program keahlian SMK (Kepmendikbudristek 244/M/2024).
// Saringan bidang + pencarian dilakukan di sisi tampilan saja (props tidak diubah).
import { computed, ref, watch } from 'vue';
import { Head } from '@inertiajs/vue3';
import BackBar from '../../Components/BackBar.vue';
import LineIcon from '../../Components/Hasil/LineIcon.vue';
import KatalogIcon from '../../Components/KatalogIcon.vue';
import { getCategoryStyle, categoryVars } from '../../config/categoryStyle';
import { openDetail, seedSmkFields } from '../../lib/detailModal';

const props = defineProps({ fields: Array });
// Modal detail program SMK (?smk=kode) memakai daftar yang sudah ada di halaman ini.
seedSmkFields(props.fields);

const fieldList = computed(() => props.fields ?? []);
const bidang = ref(fieldList.value[0]?.name ?? null); // null = semua bidang
const q = ref('');

const norm = (s) => String(s ?? '').toLowerCase();
const matches = (p, term) =>
    norm(p.name).includes(term) ||
    norm(p.code).includes(term) ||
    (p.concentrations ?? []).some((c) => norm(c).includes(term)) ||
    (p.careers ?? []).some((c) => norm(c.title).includes(term));

const shown = computed(() => {
    const term = norm(q.value.trim());
    return fieldList.value
        // Saat mencari, cari di semua bidang supaya hasil tidak terlewat.
        .filter((f) => term || bidang.value === null || f.name === bidang.value)
        .map((f) => ({ ...f, programs: term ? f.programs.filter((p) => matches(p, term)) : f.programs }))
        .filter((f) => f.programs.length);
});
const count = computed(() => shown.value.reduce((n, f) => n + f.programs.length, 0));

function pick(name) {
    bidang.value = name;
    q.value = '';
}
watch(bidang, () => document.querySelector('.smk-results')?.scrollIntoView({ block: 'nearest' }));
</script>

<template>
    <Head title="Program Keahlian SMK" />
    <div class="wrap" style="padding-top:24px">
        <BackBar />
        <section class="star-catalog smk-catalog">
            <span class="v2-label">EKSPLORASI</span>
            <h1>Program Keahlian SMK</h1>
            <p>50 program keahlian dan konsentrasinya menurut Spektrum Keahlian SMK/MAK (Kepmendikbudristek 244/M/2024).</p>
            <p class="star-notice">Nama program bisa berbeda di tiap sekolah. Referensi pekerjaan lulusan dipadankan ke KBJI 2026 dan masih draf.</p>

            <div class="smk-filter">
                <input v-model="q" type="search" aria-label="Cari program keahlian" placeholder="Cari program, konsentrasi, atau pekerjaan…">
                <div class="smk-chips" role="tablist" aria-label="Pilih bidang keahlian">
                    <button type="button" role="tab" :aria-selected="bidang === null && !q" :class="{ on: bidang === null && !q }" @click="pick(null)">Semua bidang</button>
                    <button v-for="fld in fieldList" :key="fld.name" type="button" role="tab" :aria-selected="bidang === fld.name && !q" :class="{ on: bidang === fld.name && !q }" @click="pick(fld.name)">
                        {{ fld.name }} <span>{{ fld.programs.length }}</span>
                    </button>
                </div>
            </div>

            <p class="smk-count smk-results">
                {{ count }} program<template v-if="q"> cocok dengan “{{ q }}”</template>
            </p>

            <template v-for="fld in shown" :key="fld.name">
                <h2 class="smk-field">{{ fld.name }}</h2>
                <div class="star-grid">
                    <article v-for="p in fld.programs" :key="p.code" class="star-card smk-card">
                        <div class="star-card-top"><span>Program {{ p.code }}</span><span v-if="p.holland">Kode minat {{ p.holland }}</span></div>
                        <KatalogIcon type="smk" :lookup-key="String(p.code ?? '')" :size="80">
                            <span class="star-title-icon is-cat" :style="categoryVars(getCategoryStyle('smk', fld.name))"><LineIcon :paths="getCategoryStyle('smk', fld.name).icon" /></span>
                        </KatalogIcon>
                        <h3 class="star-title-below-icon">{{ p.name }}</h3>
                        <p class="smk-conc">{{ p.concentrations.join(' · ') }}</p>
                        <div v-if="p.careers.length" class="smk-jobs">
                            <span class="smk-jobs-label">Referensi pekerjaan</span>
                            <ul>
                                <li v-for="c in p.careers" :key="c.id"><button type="button" class="smk-job" :aria-label="`Lihat detail karier ${c.title}`" @click="openDetail({ type: 'karier', id: c.id, title: c.title })">{{ c.title }}</button></li>
                            </ul>
                        </div>
                    </article>
                </div>
            </template>

            <p v-if="!count" class="smk-empty">Tidak ada program yang cocok. Coba kata lain atau pilih “Semua bidang”.</p>
        </section>
    </div>
</template>
