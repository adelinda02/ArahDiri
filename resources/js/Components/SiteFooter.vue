<script setup>
// Footer situs: blok biru dengan logo, deskripsi, kolom tautan, dan hak cipta.
// Semua tautan memakai <Link> (menghasilkan <a href>) dan hanya menuju halaman yang sudah ada.
import { Link } from '@inertiajs/vue3';
import { SOCIAL_LINKS } from '../config/social';

const year = new Date().getFullYear();

const COLUMNS = [
    {
        title: 'Eksplorasi',
        links: [
            { label: 'Jurusan', href: '/jurusan' },
            { label: 'Karier', href: '/karier' },
            { label: 'Kampus', href: '/kampus' },
            { label: 'Program SMK', href: '/program-smk' },
        ],
    },
    {
        title: 'Fitur',
        links: [
            { label: 'Tes Minat', href: '/tes', badge: 'Baru' },
            { label: 'Rekomendasi', href: '/hasil' },
            { label: 'Favorit', href: '/favorit' },
            { label: 'Riwayat Tes', href: '/riwayat' },
            { label: 'Rencana Pengembangan', href: '/langkah' },
        ],
    },
    {
        title: 'Bantuan',
        links: [
            { label: 'Panduan & Referensi', href: '/referensi' },
            { label: 'Tentang Kami', href: '/profil?buka=about' },
            { label: 'Kebijakan Privasi', href: '/privasi' },
            { label: 'Ketentuan Layanan', href: '/profil?buka=terms' },
        ],
    },
];

const SOCIAL_META = {
    instagram: { label: 'Instagram', icon: '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".6" fill="currentColor"/>' },
    tiktok: { label: 'TikTok', icon: '<path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5"/><path d="M14 3c.5 2.6 2.4 4.4 5 4.6"/>' },
    youtube: { label: 'YouTube', icon: '<rect x="2.5" y="5.5" width="19" height="13" rx="4"/><path d="m10 9.5 5 2.5-5 2.5z"/>' },
};
const social = Object.entries(SOCIAL_LINKS)
    .filter(([key, url]) => SOCIAL_META[key] && typeof url === 'string' && /^https?:\/\//.test(url.trim()))
    .map(([key, url]) => ({ key, url: url.trim(), ...SOCIAL_META[key] }));
</script>

<template>
    <footer class="site-foot">
        <div class="wrap">
            <div class="site-foot-box">
                <div class="site-foot-grid" :class="{ 'has-social': social.length }">
                    <div class="site-foot-brand">
                        <Link href="/" class="site-foot-logo" aria-label="ArahDiri, ke halaman awal">
                            <span class="site-foot-logo-mark"><img src="/arahdiri-logo-circle.png" alt="" width="140" height="140"></span>
                            <span class="site-foot-logo-text">ArahDiri</span>
                        </Link>
                        <p class="site-foot-desc">ArahDiri membantumu mengenali minat lewat tes RIASEC, menjelajahi 3.490+ program studi, ribuan karier KBJI, kampus se-Indonesia, dan program keahlian SMK.</p>
                    </div>

                    <div class="site-foot-cols">
                        <nav v-for="col in COLUMNS" :key="col.title" class="site-foot-col" :aria-label="col.title">
                            <h2 class="site-foot-title">{{ col.title }}</h2>
                            <ul>
                                <li v-for="l in col.links" :key="l.href">
                                    <Link :href="l.href" class="site-foot-link">{{ l.label }}</Link>
                                    <span v-if="l.badge" class="site-foot-badge">{{ l.badge }}</span>
                                </li>
                            </ul>
                        </nav>
                        <nav v-if="social.length" class="site-foot-col" aria-label="Sosial Media">
                            <h2 class="site-foot-title">Sosial Media</h2>
                            <ul>
                                <li v-for="s in social" :key="s.key">
                                    <a :href="s.url" class="site-foot-link site-foot-social" target="_blank" rel="noopener noreferrer">
                                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" v-html="s.icon"></svg>
                                        {{ s.label }}
                                    </a>
                                </li>
                            </ul>
                        </nav>
                    </div>
                </div>

                <div class="site-foot-legal">
                    <p class="site-foot-legal-name">ArahDiri</p>
                    <p>© {{ year }} ArahDiri · Dibuat oleh Alya, Yuni, dan Linda.</p>
                </div>
            </div>
        </div>
    </footer>
</template>
