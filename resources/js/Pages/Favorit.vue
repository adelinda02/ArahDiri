<script setup>
// Pilihan tersimpan v14 (vFavorit): jurusan, karier, kampus.
import { Head, router } from '@inertiajs/vue3';
import BackBar from '../Components/BackBar.vue';
import Go from '../Components/Go.vue';
import LineIcon from '../Components/Hasil/LineIcon.vue';
import KatalogIcon from '../Components/KatalogIcon.vue';
import { KIND_ICON } from '../lib/format';
import Icon from '../Components/Icon.vue';
import { openDetail, parseDetailUrl } from '../lib/detailModal';

defineProps({ programs: Array, careers: Array, campuses: Array });
const sections = [['programs', 'Jurusan', 'program', 'majors', '/jurusan'], ['careers', 'Karier', 'career', 'careers', '/karier'], ['campuses', 'Kampus', 'campus', 'campuses', '/kampus']];
// Detail dibuka di modal di halaman ini (?karier=, ?jurusan=, ?kampus=), bukan pindah ke katalog.
const TYPE = { program: 'jurusan', career: 'karier', campus: 'kampus' };
const LABEL = { program: 'jurusan', career: 'karier', campus: 'kampus' };
const detail = (kind, it) => openDetail({ ...(parseDetailUrl(it.url) ?? { type: TYPE[kind], id: it.id }), title: it.name });
// Kunci ikon katalog: jurusan "nama|jenjang" (jenjang = bagian pertama sub), karier kode KBJI, kampus kode PT.
const ICON_TYPE = { program: 'jurusan', career: 'karier', campus: 'kampus' };
const iconKey = (kind, it) => (kind === 'program' ? `${it.name}|${String(it.sub ?? '').split(' · ')[0]}` : String(it.id));
const remove = (kind, id) => router.post('/favorit', { kind, target_id: id }, { preserveScroll: true });
</script>

<template>
    <Head title="Pilihan tersimpan" />
    <div class="wrap" style="padding-top:24px">
        <BackBar back />
        <section class="star-catalog">
            <h1>Pilihan tersimpan</h1>
            <template v-for="s in sections" :key="s[0]">
                <h2>{{ s[1] }}</h2>
                <div class="star-grid">
                    <article v-for="it in $props[s[0]]" :key="it.id" class="star-card">
                        <div class="star-card-top">
                            <span>{{ s[1] }}</span>
                            <button type="button" class="star-favorite" aria-pressed="true" aria-label="Hapus dari favorit" @click="remove(s[2], it.id)">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.6"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z" /></svg>
                            </button>
                        </div>
                        <KatalogIcon :type="ICON_TYPE[s[2]]" :lookup-key="iconKey(s[2], it)" :size="80"><span class="star-title-icon"><LineIcon :paths="KIND_ICON[s[3]]" /></span></KatalogIcon>
                        <h3 class="star-title-below-icon">{{ it.name }}</h3>
                        <p>{{ it.sub }}</p>
                        <span v-if="it.code" class="star-score">Kode minat {{ it.code }}</span>
                        <button type="button" class="star-detail" :aria-label="`Lihat detail ${LABEL[s[2]]} ${it.name}`" @click="detail(s[2], it)">Lihat detail <Icon name="arrow-right" :size="14" /></button>
                    </article>
                    <p v-if="!$props[s[0]].length" class="lead" style="grid-column:1/-1">Belum ada {{ s[1].toLowerCase() }} yang disimpan. <Go :href="s[4]" class="v2-link">Jelajahi {{ s[1].toLowerCase() }} <Icon name="arrow-up-right" :size="14" /></Go></p>
                </div>
            </template>
        </section>
    </div>
</template>
