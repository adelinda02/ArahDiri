<script setup>
// Navigasi halaman untuk paginator Laravel.
import { router } from '@inertiajs/vue3';
import Icon from '../Icon.vue';
defineProps({ p: Object, label: { type: String, default: 'baris' } });

// URL halaman dari server bisa berawalan "http://" (di belakang proxy HTTPS), dan
// browser memblokir permintaan itu dari halaman "https://" sehingga tombol tidak
// berbuat apa-apa. Ambil path + query-nya saja supaya selalu ke domain yang sama.
const go = (url) => {
    const u = new URL(url, window.location.href);
    router.visit(u.pathname + u.search, { preserveScroll: true });
};
</script>

<template>
    <div class="pagination">
        <span>{{ p.total.toLocaleString('id-ID') }} {{ label }} · Halaman {{ p.current_page }} dari {{ p.last_page || 1 }}</span>
        <div>
            <button v-if="p.prev_page_url" type="button" @click="go(p.prev_page_url)"><Icon name="arrow-left" :size="14" /> Sebelumnya</button>
            <button v-if="p.next_page_url" type="button" @click="go(p.next_page_url)">Berikutnya <Icon name="arrow-right" :size="14" /></button>
        </div>
    </div>
</template>
