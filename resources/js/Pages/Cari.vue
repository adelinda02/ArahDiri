<script setup>
// Hasil pencarian lengkap dari kotak cari header.
import { Head } from '@inertiajs/vue3';
import { openDetail, parseDetailUrl } from '../lib/detailModal';
import KatalogIcon from '../Components/KatalogIcon.vue';

defineProps({ q: { type: String, default: '' }, results: { type: Object, required: true } });
const LABEL = { programs: 'jurusan', careers: 'karier', campuses: 'kampus' };
// Saran jurusan berjudul "Nama (Jenjang)" → kunci ikon "Nama|Jenjang".
const majorKey = (name) => { const m = /^(.*) \(([^()]+)\)$/.exec(String(name ?? '')); return m ? `${m[1]}|${m[2]}` : ''; };
const ICON = { programs: 'jurusan', careers: 'karier', campuses: 'kampus' };
const iconKey = (sec, it) => (sec === 'programs' ? majorKey(it.name) : String(it.code ?? ''));
const detail = (it) => { const d = parseDetailUrl(it.url); if (d) openDetail({ ...d, title: it.name }); };
</script>

<template>
    <Head :title="`Cari: ${q}`" />
    <div class="wrap" style="padding-top:24px">
        <div class="v2-dash-heading">
            <div>
                <div class="ed-kicker">HASIL PENCARIAN</div>
                <h1>&ldquo;{{ q }}&rdquo;</h1>
                <p>{{ results.programs.length + results.careers.length + results.campuses.length }} hasil dari katalog jurusan, profesi KBJI, dan kampus.</p>
            </div>
        </div>
        <div v-for="sec in [['programs', 'Jurusan Kuliah'], ['careers', 'Karier & Profesi'], ['campuses', 'Kampus']]" :key="sec[0]" class="search-section" style="margin-bottom:24px">
            <template v-if="results[sec[0]].length">
                <div class="search-sec-title">{{ sec[1] }} ({{ results[sec[0]].length }})</div>
                <button v-for="it in results[sec[0]]" :key="it.key ?? it.code" type="button" class="search-item search-item--kampus" :aria-label="`Lihat detail ${LABEL[sec[0]]} ${it.name}`" @click="detail(it)">
                    <KatalogIcon :type="ICON[sec[0]]" :lookup-key="iconKey(sec[0], it)" :size="40" />
                    <div class="search-item-info"><span class="search-item-title">{{ it.name }}</span><span class="search-item-sub">{{ it.sub }}</span></div>
                    <span class="search-item-tag">{{ it.tag ?? 'Profesi' }}</span>
                </button>
            </template>
        </div>
    </div>
</template>
