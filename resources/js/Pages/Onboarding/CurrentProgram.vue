<script setup>
// Langkah awal jenjang Mahasiswa: pilih kampus (cari) lalu prodi yang sedang dijalani. Pengakuan sendiri, tanpa verifikasi.
import { computed, ref, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { isUmb, umbFaculty, umbFacultyRank, umbPeminatan, umbSearchText } from '../../lib/umbFaculty';

const props = defineProps({
    current: { type: Object, default: null }, // { program_offering_id, program, campus, semester }
    feelsMismatch: { type: Boolean, default: null }, // jawaban "merasa salah jurusan?"; null = belum menjawab
});

const form = useForm({
    program_offering_id: props.current?.program_offering_id ?? null,
    semester: props.current?.semester ?? '',
    self_declared: false,
    feels_mismatch: props.feelsMismatch,
});

const getJson = async (url) => {
    const r = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
    if (!r.ok) throw new Error('HTTP ' + r.status);
    return r.json();
};

// 1) Kampus
const campus = ref(props.current?.campus ?? null);
const campusQuery = ref('');
const campusResults = ref([]);
const searching = ref(false);
let timer;
watch(campusQuery, (q) => {
    clearTimeout(timer);
    if (q.trim().length < 2) { campusResults.value = []; return; }
    timer = setTimeout(async () => {
        searching.value = true;
        try { campusResults.value = await getJson('/mulai/prodi/kampus?q=' + encodeURIComponent(q.trim())); } catch (e) { campusResults.value = []; }
        searching.value = false;
    }, 250);
});

// 2) Prodi di kampus terpilih
const programs = ref([]);
const loadingPrograms = ref(false);
const programFilter = ref('');
async function loadPrograms(id) {
    loadingPrograms.value = true;
    try { programs.value = await getJson('/mulai/prodi/kampus/' + id); } catch (e) { programs.value = []; }
    loadingPrograms.value = false;
    restorePeminatan();
}
if (campus.value) loadPrograms(campus.value.id);

function chooseCampus(c) {
    campus.value = c;
    campusQuery.value = '';
    campusResults.value = [];
    form.program_offering_id = null;
    choice.value = null;
    programFilter.value = '';
    loadPrograms(c.id);
}
function changeCampus() {
    campus.value = null;
    programs.value = [];
    form.program_offering_id = null;
    choice.value = null;
}
// Untuk UMB: tampilkan fakultas (bukan rumpun ilmu), urutkan per fakultas, tampilkan peminatan
// resmi sebagai pilihan tersendiri di bawah prodinya, dan cari juga lewat nama fakultas/peminatan.
// Memilih peminatan tetap menyimpan program_offering_id prodi induknya (kontrak form tidak berubah).
const umb = computed(() => isUmb(campus.value));
const choice = ref(form.program_offering_id ? 'o' + form.program_offering_id : null);
const editingProgram = ref(false);
function choose(row) {
    choice.value = row.key;
    form.program_offering_id = row.offeringId;
    editingProgram.value = false;
    programFilter.value = '';
    rememberPeminatan(row);
}
// Peminatan belum disimpan server (hanya prodi induknya), jadi pilihan peminatan diingat di browser
// supaya tetap tampil saat halaman dibuka lagi.
const PEMINATAN_KEY = 'arahdiri.peminatan';
function rememberPeminatan(row) {
    try {
        if (row.peminatan) localStorage.setItem(PEMINATAN_KEY, JSON.stringify({ offeringId: row.offeringId, name: row.name }));
        else localStorage.removeItem(PEMINATAN_KEY);
    } catch (e) { /* penyimpanan browser tidak tersedia */ }
}
function restorePeminatan() {
    let saved = null;
    try { saved = JSON.parse(localStorage.getItem(PEMINATAN_KEY) || 'null'); } catch (e) { saved = null; }
    if (!saved || saved.offeringId !== form.program_offering_id) return;
    const row = rows.value.find((r) => r.peminatan && r.offeringId === saved.offeringId && r.name === saved.name);
    if (row) choice.value = row.key;
}
const chosenRow = computed(() => rows.value.find((r) => r.key === choice.value) ?? null);
const rows = computed(() => {
    const list = umb.value
        ? [...programs.value].sort((a, b) => umbFacultyRank(a.name) - umbFacultyRank(b.name)
            || a.name.localeCompare(b.name, 'id') || a.level.localeCompare(b.level))
        : programs.value;
    return list.flatMap((p) => {
        const faculty = umb.value ? umbFaculty(p.name) : null;
        const base = (p.name + ' ' + p.level + ' ' + (p.field ?? '') + (umb.value ? ' ' + umbSearchText(p.name) : '')).toLowerCase();
        const main = { key: 'o' + p.id, offeringId: p.id, name: p.name, sub: [p.level, faculty || p.field].filter(Boolean).join(' · '), faculty, hay: base };
        const subs = umb.value ? umbPeminatan(p.name, p.level).map((m, i) => ({
            key: 'o' + p.id + 'm' + i, offeringId: p.id, name: m.name, peminatan: true, faculty,
            sub: 'Peminatan ' + p.name + ' · ' + p.level,
            hay: (m.name + ' ' + (m.alias ?? '') + ' peminatan ' + base).toLowerCase(),
        })) : [];
        return [main, ...subs];
    });
});
const shownRows = computed(() => {
    const words = programFilter.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
    return words.length ? rows.value.filter((r) => words.every((w) => r.hay.includes(w))) : rows.value;
});
// Judul grup fakultas muncul di atas baris pertama tiap fakultas (UMB saja).
const groupHeading = (i) => {
    if (!umb.value) return null;
    const cur = shownRows.value[i].faculty;
    return cur && (i === 0 || shownRows.value[i - 1].faculty !== cur) ? cur : null;
};
const place = (c) => [c.city, c.province].filter(Boolean).join(', ');

function submit() { form.post('/mulai/prodi'); }
</script>

<template>
    <Head title="Kampus dan prodimu" />
    <section class="login-wrap">
        <div class="login-card" style="max-width:560px;margin:32px auto;padding:32px">
            <img src="/brand-logo.png" alt="ArahDiri" style="width:64px;height:64px;border-radius:50%;display:block;margin:0 auto 16px">
            <h1 style="font-size:28px">Kampus dan prodimu saat ini</h1>
            <p>Pilih kampus dan prodi D3/D4/S1 yang sedang kamu jalani, lalu jawab satu pertanyaan singkat. Jawabanmu menentukan arah rekomendasi setelah tes.</p>
            <form class="login-form" novalidate @submit.prevent="submit">
                <!-- Langkah 1: kampus -->
                <div class="onb-step"><span class="onb-step-no">1</span><b>Kampus</b></div>
                <div v-if="campus" class="onb-chosen">
                    <div><b>{{ campus.name }}</b><small v-if="place(campus)">{{ place(campus) }}</small></div>
                    <button type="button" class="v2-link" @click="changeCampus">Ganti</button>
                </div>
                <template v-else>
                    <label>Cari kampus<input v-model="campusQuery" class="login-input" type="search" placeholder="Contoh: Universitas Indonesia atau Bandung" autocomplete="off"></label>
                    <div v-if="campusQuery.trim().length >= 2" class="umb-prodi-list" role="listbox" aria-label="Hasil pencarian kampus">
                        <button v-for="c in campusResults" :key="c.id" type="button" class="umb-prodi-option onb-option" @click="chooseCampus(c)">
                            <span>{{ c.name }} <small>{{ place(c) || 'Lokasi tidak tercatat' }}</small></span>
                        </button>
                        <p v-if="searching" style="opacity:.7">Mencari…</p>
                        <p v-else-if="!campusResults.length" style="opacity:.7">Kampus tidak ditemukan. Coba nama singkat atau nama kota.</p>
                    </div>
                </template>

                <!-- Langkah 2: prodi -->
                <template v-if="campus">
                    <div class="onb-step"><span class="onb-step-no">2</span><b>Prodi</b></div>
                    <div v-if="chosenRow && !editingProgram" class="onb-chosen">
                        <div><b>{{ chosenRow.name }}</b><small>{{ chosenRow.sub }}</small></div>
                        <button type="button" class="v2-link" @click="editingProgram = true">Ganti</button>
                    </div>
                    <template v-else>
                    <label>Cari prodi<input v-model="programFilter" class="login-input" type="search" placeholder="Contoh: Teknik Informatika atau Public Relations" autocomplete="off"></label>
                    <div class="umb-prodi-list" role="radiogroup" aria-label="Prodi">
                        <p v-if="loadingPrograms" style="opacity:.7">Memuat prodi…</p>
                        <template v-for="(r, i) in shownRows" v-else :key="r.key">
                            <p v-if="groupHeading(i)" class="onb-prodi-group">{{ groupHeading(i) }}</p>
                            <label class="umb-prodi-option" :class="{ selected: choice === r.key, 'onb-peminatan': r.peminatan }">
                                <input :checked="choice === r.key" type="radio" name="program_choice" :value="r.key" @change="choose(r)">
                                <span>{{ r.name }} <small>{{ r.sub }}</small></span>
                            </label>
                        </template>
                        <p v-if="!loadingPrograms && !shownRows.length" style="opacity:.7">Prodi tidak ditemukan.</p>
                    </div>
                    </template>
                </template>
                <span v-if="form.errors.program_offering_id" class="field-error">{{ form.errors.program_offering_id }}</span>

                <!-- Langkah 3: perasaan terhadap jurusan -->
                <div class="onb-step"><span class="onb-step-no">3</span><b>Apakah saat ini kamu merasa salah jurusan?</b></div>
                <div class="onb-choice" role="radiogroup" aria-label="Apakah saat ini kamu merasa salah jurusan?">
                    <label class="umb-prodi-option" :class="{ selected: form.feels_mismatch === true }">
                        <input v-model="form.feels_mismatch" type="radio" name="feels_mismatch" :value="true">
                        <span>Iya, merasa salah jurusan <small>Kami carikan karier yang cocok dengan minatmu, lalu jurusan yang sejalan dengan karier itu.</small></span>
                    </label>
                    <label class="umb-prodi-option" :class="{ selected: form.feels_mismatch === false }">
                        <input v-model="form.feels_mismatch" type="radio" name="feels_mismatch" :value="false">
                        <span>Tidak, aku suka jurusanku <small>Kami tunjukkan profesi dari jurusanmu yang paling cocok dengan minatmu.</small></span>
                    </label>
                </div>
                <span v-if="form.errors.feels_mismatch" class="field-error">{{ form.errors.feels_mismatch }}</span>

                <label>Semester saat ini<select v-model="form.semester" class="login-input" name="semester">
                        <option value="">Pilih semester</option>
                        <option v-for="s in 14" :key="s" :value="s">Semester {{ s }}</option>
                    </select>
                    <span v-if="form.errors.semester" class="field-error">{{ form.errors.semester }}</span></label>
                <label class="login-remember-wrap"><input v-model="form.self_declared" type="checkbox"> Saya menyatakan sedang kuliah di prodi dan kampus ini.</label>
                <span v-if="form.errors.self_declared" class="field-error">{{ form.errors.self_declared }}</span>
                <button class="btn btn-primary" type="submit" :disabled="form.processing || !form.program_offering_id || form.feels_mismatch === null">Simpan dan lanjut</button>
            </form>
        </div>
    </section>
</template>
