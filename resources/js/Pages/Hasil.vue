<script setup>
// Halaman hasil v14 (vHasil): header, tab, kartu 3 minat, radar, arti kombinasi, 6 dimensi, kelebihan/area.
// Rekomendasi per jenjang (tab Jurusan/Karier/Kampus) masuk di Tahap 3.
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import Go from '../Components/Go.vue';
import ResultBanner from '../Components/Hasil/ResultBanner.vue';
import ResultTabs from '../Components/Hasil/ResultTabs.vue';
import RiasecRadar from '../Components/Hasil/RiasecRadar.vue';
import TopInterests from '../Components/Hasil/TopInterests.vue';
import InterestCardModal from '../Components/Hasil/InterestCardModal.vue';
import RecSummary from '../Components/Hasil/RecSummary.vue';
import TabJurusan from '../Components/Hasil/TabJurusan.vue';
import TabKarier from '../Components/Hasil/TabKarier.vue';
import TabKampus from '../Components/Hasil/TabKampus.vue';
import { ORDER, DIM, ICON, artiKombinasi, pros, devAreas, sortRiasec } from '../lib/riasec';
import { getNickname, buildCardDescription } from '../config/interestNicknames';
import Icon from '../Components/Icon.vue';

const props = defineProps({
    result: { type: Object, default: null }, // { code, raw, norm, rank, max, level, completed_at }
    recs: { type: Object, default: null }, // rekomendasi per jenjang (RecommendationPresenter)
    favorites: { type: Object, default: () => ({}) },
    answered: { type: Number, default: 0 },
    total: { type: Number, default: 50 },
    reportCategories: { type: Object, default: () => ({}) },
});

// Laporan "hasil tidak sesuai" → kotak masuk admin.
const reporting = ref(false);
const report = useForm({ category: 'tidak_sesuai_minat', message: '' });
function sendReport() {
    report.post(`/hasil/${R.value.session_id}/laporan`, { preserveScroll: true, onSuccess: () => { reporting.value = false; report.reset(); } });
}

const tab = ref('ringkasan');
// Tab awal dari ?tab (karier <-> karir internal).
{
    const q = new URLSearchParams(window.location.search);
    let t0 = q.get('tab');
    if (t0 === 'karier') t0 = 'karir';
    if (t0 && ['ringkasan', 'jurusan', 'karir', 'kampus'].includes(t0)) tab.value = t0;
}
const startIdx = ref(0);
function openTab(t, i = 0) {
    startIdx.value = i;
    tab.value = t;
    const u = new URL(window.location.href);
    u.searchParams.set('tab', t === 'karir' ? 'karier' : t);
    window.history.pushState(window.history.state, '', u.pathname + u.search + u.hash);
    document.querySelector('.result-tabs')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}
// SMP dan mahasiswa tidak dipilihkan kampus: tab Kampus hanya untuk SMA/SMK.
const tabs = computed(() => [['ringkasan', ' Ringkasan'], ['jurusan', props.recs?.level === 'mhs' ? ' Detail' : ' Jurusan'], ['karir', ' Karier'], ...(['smp', 'mhs'].includes(props.recs?.level) ? [] : [['kampus', ' Kampus']])]);
const page = usePage();
const R = computed(() => props.result);
// Urutan RIASEC dengan tie-break tunggal (dipakai banner, kartu minat, dimensi).
const order = computed(() => (R.value ? sortRiasec(R.value.norm, R.value.raw) : []));
const top3 = computed(() => order.value.slice(0, 3));
const pct = (t) => Math.round((R.value.norm[t] ?? 0) * 100);

// Julukan + kartu minat.
const nickname = computed(() => getNickname(order.value));
const cardDesc = computed(() => buildCardDescription(order.value));
const cardOpen = ref(false);
const userName = computed(() => page.props.auth?.user?.name ?? '');
const userLevel = computed(() => page.props.auth?.user?.level_label ?? '');

// Rekomendasi #1 untuk kotak "Cocok" di kartu minat (per jenjang, tanpa ubah data).
const topRec = computed(() => {
    const r = props.recs;
    if (!r) return null;
    const mk = (label, score) => (label ? { label, pct: Math.round((score ?? 0) * 100) } : null);
    if (r.level === 'sma_smk' && r.programs?.length) return mk(r.programs[0].name, r.programs[0].score);
    if (r.level === 'mhs' && r.careers?.length) return mk(r.careers[0].title, r.careers[0].score);
    if (r.level === 'smp' && r.career_paths?.length) { const p = r.career_paths[0]; return mk(p.programs?.[0]?.name ?? p.sma?.name, p.score); }
    return null;
});
// Nama 3 dimensi dominan, dirangkai "A, B, dan C" untuk panel Hasil Utama.
const domSentence = computed(() => {
    const n = top3.value.map((t) => DIM[t].name);
    return n.length <= 1 ? n.join('') : `${n.slice(0, -1).join(', ')}, dan ${n[n.length - 1]}`;
});
const arti = computed(() => (R.value ? artiKombinasi(R.value.code, top3.value) : ''));
const completedAt = computed(() => R.value?.completed_at
    ? new Date(R.value.completed_at).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' }) + ' WIB'
    : '');

function restart() { router.visit('/tes'); }
function downloadPdf() { window.open(`/hasil/${R.value.session_id}/cetak`, '_blank', 'noopener'); }
function scrollToRec() { document.querySelector('#rekomendasi-ringkas-sec')?.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
</script>

<template>
    <Head title="Hasil Tes" />

    <div v-if="!R" class="wrap" style="max-width:680px;padding-top:20px">
        <div class="panel">
            <h2 style="font-size:1.3rem;font-weight:800;color:var(--ink);margin-top:0">Hasil Belum Tersedia</h2>
            <p class="lead" style="margin-top:6px">Kamu belum menyelesaikan tes minat bakat<template v-if="answered > 0"> ({{ answered }} dari {{ total }} pertanyaan telah dijawab)</template>. Selesaikan seluruh {{ total }} pernyataan RIASEC untuk membuka rekomendasi lengkap.</p>
            <div class="btn-row" style="margin-top:18px">
                <Go href="/tes" class="btn btn-primary">{{ answered > 0 ? `Lanjutkan Tes (Pernyataan ${answered + 1})` : 'Mulai Tes RIASEC Sekarang' }}</Go>
                <Go href="/beranda" class="btn">Kembali ke Beranda</Go>
            </div>
        </div>
    </div>

    <div v-else class="hasil-mobile-frame">
                <ResultBanner :nickname="nickname" :order="order" :date="R.completed_at" @card="cardOpen = true" @restart="restart" />

        <ResultTabs v-model="tab" :tabs="tabs" />

        <template v-if="tab === 'ringkasan'">
            <div class="result-summary-grid">
                <section class="rs-card">
                    <h2 class="rs-card-title">Peta 6 dimensi minat</h2>
                    <RiasecRadar :norm="R.norm" :raw="R.raw" :max="R.max" :code="R.code" />
                </section>
                <section class="rs-card">
                    <h2 class="rs-card-title">Tiga minat terkuatmu</h2>
                    <TopInterests :order="order" :norm="R.norm" :raw="R.raw" />
                </section>
            </div>

            <section class="rs-card rs-arti">
                <h2 class="rs-card-title">Apa arti kombinasi minatmu?</h2>
                <p class="rs-arti-text">{{ arti }}</p>
                <p class="rs-arti-note">Ini gambaran kecenderungan minat, bukan batasan kemampuan atau penentu karier mutlak.</p>
            </section>

            <section class="ad-dimensions">
                <div class="ad-section-heading">
                    <div>
                        <span class="v2-label">SKOR LENGKAP TESMU</span>
                        <h2>Profil 6 Dimensi RIASEC</h2>
                        <p>Skor setiap dimensi berasal dari jawaban tesmu, dibandingkan dengan skor maksimal dimensi tersebut.</p>
                    </div>
                    <span class="ad-code"><svg class="ad-spark" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l2.2 7.3L22 12l-7.8 2.7L12 22l-2.2-7.3L2 12l7.8-2.7z" /></svg>Kode minat: <b>{{ R.code }}</b></span>
                </div>
                <div class="ad-dimension-grid">
                    <article v-for="t in ORDER" :key="t" class="ad-dimension" :class="{ 'ad-top': top3.includes(t) }">
                        <div class="ad-dim-head">
                            <div class="ad-dim-head-left">
                                <span class="ad-letter ad-dimension-icon" :title="t">
                                    <svg class="arah-line-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" v-html="ICON[t]"></svg>
                                </span>
                                <h3>{{ DIM[t].name }}</h3>
                            </div>
                            <div class="ad-dim-head-right">
                                <span v-if="top3.includes(t)" class="ad-dom-badge"><svg class="ad-spark" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l2.2 7.3L22 12l-7.8 2.7L12 22l-2.2-7.3L2 12l7.8-2.7z" /></svg>Dominan #{{ top3.indexOf(t) + 1 }}</span>
                                <strong>{{ pct(t) }}%</strong>
                            </div>
                        </div>
                        <div class="ad-dim-meta">
                            <span>{{ top3.includes(t) ? `Minat tertinggi #${top3.indexOf(t) + 1}` : DIM[t].alias }}</span>
                            <span>{{ R.raw[t] }}/{{ R.max[t] }} poin</span>
                        </div>
                        <div class="ad-meter" role="meter" :aria-label="DIM[t].name" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="pct(t)"><i :style="{ width: pct(t) + '%' }"></i></div>
                        <p>{{ DIM[t].desc }}</p>
                    </article>
                </div>
                <div class="ad-hasil-utama">
                    <span class="ad-hu-label"><svg class="ad-spark" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l2.2 7.3L22 12l-7.8 2.7L12 22l-2.2-7.3L2 12l7.8-2.7z" /></svg>Hasil Utama</span>
                    <p>Kode minat <b>{{ R.code }}</b> menunjukkan bahwa kamu paling dominan pada tipe <b>{{ domSentence }}</b>.</p>
                </div>
                <div class="hasil-two-cards-grid hasil-synergy-meta-grid">
                    <div class="pastel-card pastel-card-pros card-pros">
                        <div class="pastel-card-header"><h3 class="pastel-header-title">Kelebihan &amp; Potensi</h3></div>
                        <ul class="pastel-bullets meta-list-wrap">
                            <li v-for="p in pros(top3)" :key="p.title" class="pastel-bullet-item"><div><b>{{ p.title }}:</b> {{ p.desc }}</div></li>
                        </ul>
                    </div>
                    <div class="pastel-card pastel-card-cons card-cons">
                        <div class="pastel-card-header"><h3 class="pastel-header-title">Area yang Bisa Dikembangkan</h3></div>
                        <ul class="pastel-bullets meta-list-wrap">
                            <li v-for="p in devAreas(top3)" :key="p.title" class="pastel-bullet-item"><div><b>{{ p.title }}:</b> {{ p.desc }}</div></li>
                        </ul>
                    </div>
                </div>
            </section>

            <RecSummary v-if="recs" :recs="recs" :code="R.code" :top3="top3" :norm="R.norm" :favorites="favorites" @open="openTab" />
        </template>

        <TabJurusan v-else-if="tab === 'jurusan' && recs" :recs="recs" :start="startIdx" />
        <TabKarier v-else-if="tab === 'karir' && recs" :recs="recs" />
        <TabKampus v-else-if="tab === 'kampus' && recs" :recs="recs" />

        <div v-if="recs" class="hasil-foot-actions">
            <button type="button" class="hasil-pdf-link" @click="downloadPdf"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3" /></svg>Unduh laporan PDF</button>
        </div>
        <p v-if="recs" class="hasil-report-link">Rekomendasinya terasa tidak cocok denganmu? <button type="button" @click="reporting = true">Beri tahu kami</button></p>

        <div id="cp"></div>

        <InterestCardModal v-if="R" :open="cardOpen" :nickname="nickname" :name="userName" :level="userLevel" :order="order" :description="cardDesc" :code="R.code" :rec="topRec" @close="cardOpen = false" />
    </div>

    <Teleport to="body">
        <div v-if="reporting" class="career-modal-backdrop open" role="dialog" aria-modal="true" aria-labelledby="report-title" style="display:flex" @click.self="reporting = false" @keydown.esc="reporting = false">
            <div class="career-modal-dialog profile-modal-dialog">
                <button type="button" class="career-modal-close" aria-label="Tutup jendela" @click="reporting = false">&#10005;</button>
                <div class="pmodal-header">
                    <div>
                        <h3 id="report-title" class="pmodal-title">Laporkan hasil tidak sesuai</h3>
                        <p class="pmodal-sub">Laporanmu membantu tim ArahDiri memperbaiki rekomendasi. Identitasmu tidak ditampilkan ke peninjau.</p>
                    </div>
                </div>
                <form class="pmodal-body" @submit.prevent="sendReport">
                    <div class="pform-group">
                        <label class="pform-label" for="rep-cat">Apa yang terasa tidak sesuai?</label>
                        <select id="rep-cat" v-model="report.category" class="pform-input"><option v-for="(l, k) in reportCategories" :key="k" :value="k">{{ l }}</option></select>
                    </div>
                    <div class="pform-group">
                        <label class="pform-label" for="rep-msg">Ceritakan sedikit (opsional)</label>
                        <textarea id="rep-msg" v-model="report.message" class="pform-input" rows="4" maxlength="1000" placeholder="Mis. aku suka menggambar, tapi yang muncul justru akuntansi."></textarea>
                        <span v-if="report.errors.message || report.errors.category" class="field-error">{{ report.errors.message || report.errors.category }}</span>
                    </div>
                    <div class="pmodal-footer" style="padding:0;border:0;background:transparent">
                        <button type="submit" class="btn btn-primary" :disabled="report.processing">Kirim laporan</button>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>
