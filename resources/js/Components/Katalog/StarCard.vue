<script setup>
// Kartu katalog v14 (article.star-card) dengan tombol favorit.
import { router } from '@inertiajs/vue3';
import { computed } from 'vue';
import LineIcon from '../Hasil/LineIcon.vue';
import { KIND_ICON } from '../../lib/format';
import Icon from '../Icon.vue';
import KatalogIcon from '../KatalogIcon.vue';
import { categoryVars } from '../../config/categoryStyle';

const props = defineProps({
    kind: { type: String, required: true }, // program | career | campus
    id: { type: String, required: true },
    label: String, title: String, sub: String, score: String,
    level: String, // jurusan: jenjang, dipasangkan dengan title untuk mencari ikon
    fav: Boolean,
    category: Object, // opsional: { icon, bg, fg } dari config/categoryStyle
    loggedIn: Boolean,
});
const emit = defineEmits(['detail']);
const icon = { program: 'majors', career: 'careers', campus: 'campuses' }[props.kind];
const iconType = { program: 'jurusan', career: 'karier', campus: 'kampus' }[props.kind];
// Kunci manifest: jurusan "nama|jenjang", karier kode KBJI, kampus kode PT (= id kartu karier/kampus).
const iconKey = computed(() => (iconType === 'jurusan' ? `${props.title}|${props.level}` : props.id));
function toggleFav() {
    if (!props.loggedIn) return router.visit('/masuk');
    router.post('/favorit', { kind: props.kind, target_id: props.id }, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <article class="star-card">
        <div class="star-card-top">
            <span>{{ label }}</span>
            <button type="button" class="star-favorite" :aria-pressed="fav ? 'true' : 'false'" :aria-label="fav ? 'Hapus dari favorit' : 'Simpan ke favorit'" @click="toggleFav">
                <svg width="20" height="20" viewBox="0 0 24 24" :fill="fav ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="1.6"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z" /></svg>
            </button>
        </div>
        <template v-if="iconType">
            <KatalogIcon :type="iconType" :lookup-key="iconKey" :size="80">
                <span class="star-title-icon" :class="{ 'is-cat': category }" :style="category ? categoryVars(category) : null"><LineIcon :paths="category?.icon ?? KIND_ICON[icon]" /></span>
            </KatalogIcon>
            <h3 class="star-title-below-icon">{{ title }}</h3>
        </template>
        <h3 v-else class="star-title-with-icon"><span class="star-title-icon" :class="{ 'is-cat': category }" :style="category ? categoryVars(category) : null"><LineIcon :paths="category?.icon ?? KIND_ICON[icon]" /></span><span>{{ title }}</span></h3>
        <p>{{ sub }}</p>
        <span v-if="score" class="star-score">{{ score }}</span>
        <button type="button" class="star-detail" @click="emit('detail', id)">Lihat detail <Icon name="arrow-right" :size="14" /></button>
    </article>
</template>
