<script setup>
// Impor data hasil tes periode sebelumnya (CSV / Excel): unggah → pratinjau & validasi → konfirmasi.
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import Icon from '../Icon.vue';

const props = defineProps({ levels: Object });

const dlg = ref(null);
const input = ref(null);
const file = ref(null);
const jenjang = ref('');
const busy = ref(false);
const error = ref('');
const preview = ref(null);
const show = ref('semua');
const done = ref('');

const STATUS = { ok: 'Siap diimpor', duplikat: 'Duplikat', gagal: 'Gagal' };
const rows = computed(() => (preview.value?.rows ?? []).filter((r) => show.value === 'semua' || r.status === show.value));

function open() {
    file.value = null; preview.value = null; error.value = ''; done.value = ''; show.value = 'semua'; jenjang.value = '';
    if (input.value) input.value.value = '';
    dlg.value.showModal();
}

function xsrf() {
    const m = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return m ? decodeURIComponent(m[1]) : '';
}

function pick(e) {
    file.value = e.target.files?.[0] ?? null;
    preview.value = null; error.value = ''; done.value = '';
    if (file.value) check();
}

async function check() {
    if (!file.value) return;
    busy.value = true; error.value = ''; preview.value = null;
    const body = new FormData();
    body.append('file', file.value);
    if (jenjang.value) body.append('jenjang', jenjang.value);
    try {
        const r = await fetch('/admin/hasil/impor/pratinjau', {
            method: 'POST', credentials: 'same-origin', body,
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-XSRF-TOKEN': xsrf() },
        });
        const j = await r.json().catch(() => ({}));
        if (!r.ok) {
            error.value = j.errors ? Object.values(j.errors).flat()[0] : (j.message || 'File tidak bisa diperiksa (kode ' + r.status + ').');
            return;
        }
        preview.value = j;
    } catch {
        error.value = 'Koneksi terputus. Coba lagi.';
    } finally {
        busy.value = false;
    }
}

function confirmImport() {
    if (!file.value || !preview.value?.summary.valid) return;
    busy.value = true;
    router.post('/admin/hasil/impor', { file: file.value, ...(jenjang.value ? { jenjang: jenjang.value } : {}) }, {
        forceFormData: true, preserveScroll: true,
        onSuccess: (page) => {
            const f = page.props.flash || {};
            if (f.error) { error.value = f.error; return; }
            done.value = f.status || 'Impor selesai.';
            preview.value = null; file.value = null;
            if (input.value) input.value.value = '';
        },
        onError: (e) => { error.value = Object.values(e)[0] || 'Impor gagal.'; },
        onFinish: () => { busy.value = false; },
    });
}
</script>

<template>
    <button type="button" style="padding:11px 16px;border:1px solid var(--line);border-radius:10px" @click="open">Impor Data</button>

    <dialog ref="dlg" aria-labelledby="imp-title">
        <div class="dialog-head">
            <div><span class="eyebrow">Data hasil tes</span><h2 id="imp-title">Impor data hasil tes</h2></div>
            <button type="button" class="quiet" aria-label="Tutup" @click="dlg.close()"><Icon name="x" :size="16" /></button>
        </div>

        <p class="notice">
            Unggah data hasil tes periode sebelumnya dalam format <b>CSV</b> atau <b>Excel (.xlsx)</b>. Data akan diperiksa dulu sebelum disimpan.
            Isi kolom <b>jawaban_1–50</b> (angka 1–5) atau <b>skor_r–skor_c</b>; kode Holland dihitung otomatis.
            Data lama tidak diubah, dan data yang sudah ada otomatis ditandai duplikat.
            Unduh template: <a href="/admin/hasil/impor/template">Excel (.xlsx)</a> · <a href="/admin/hasil/impor/template?format=csv">CSV</a>
        </p>

        <div class="form-grid" style="margin-top:18px">
            <div class="field">
                <label for="imp-file">File data (.csv / .xlsx)</label>
                <input id="imp-file" ref="input" type="file" accept=".csv,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" :disabled="busy" @change="pick">
            </div>
            <div class="field">
                <label for="imp-level">Jenjang untuk baris tanpa jenjang</label>
                <select id="imp-level" v-model="jenjang" :disabled="busy" @change="check">
                    <option value="">Ikuti kolom “jenjang” di file</option>
                    <option v-for="(l, k) in levels" :key="k" :value="k">{{ l }}</option>
                </select>
            </div>
        </div>

        <p v-if="busy && !preview" style="color:var(--muted)">Memeriksa file…</p>
        <p v-if="error" class="error" role="alert">{{ error }}</p>
        <p v-if="done" class="notice" role="status" style="margin-top:16px"><b>{{ done }}</b> Data baru sudah tampil di tabel Data hasil tes.</p>

        <template v-if="preview">
            <h3 style="margin:22px 0 10px;font-size:var(--fs-small)">Pratinjau & validasi</h3>
            <p style="margin:0 0 12px;font-size:var(--fs-caption);color:var(--muted)">
                {{ preview.summary.total }} baris dibaca (dihitung dari {{ { jawaban: 'jawaban per butir', skor: 'skor per dimensi', campuran: 'jawaban per butir atau skor per dimensi' }[preview.source] }}):
                <b style="color:var(--ink)">{{ preview.summary.valid }} siap diimpor</b>,
                <b style="color:var(--ink)">{{ preview.summary.duplicate }} duplikat</b>,
                <b style="color:#a83232">{{ preview.summary.failed }} gagal</b>.
                Hanya baris “Siap diimpor” yang akan disimpan.
            </p>
            <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px">
                <select v-model="show" aria-label="Tampilkan baris">
                    <option value="semua">Semua baris</option>
                    <option value="ok">Siap diimpor</option>
                    <option value="duplikat">Duplikat</option>
                    <option value="gagal">Gagal</option>
                </select>
            </div>
            <div class="table-wrap" style="max-height:340px">
                <table>
                    <thead><tr><th>Baris</th><th>Status</th><th>Jenjang</th><th>Selesai (WIB)</th><th>Kode Holland</th><th>Keterangan</th></tr></thead>
                    <tbody>
                        <tr v-for="r in rows.slice(0, 500)" :key="r.row">
                            <td>{{ r.row }}</td>
                            <td><span class="badge" :class="{ hidden: r.status === 'duplikat' }" :style="r.status === 'gagal' ? 'background:#fff0f0;border-color:#efc7c7;color:#a83232' : ''">{{ STATUS[r.status] }}</span></td>
                            <td>{{ r.level }}</td>
                            <td>{{ r.date }}</td>
                            <td><strong>{{ r.code }}</strong></td>
                            <td>{{ r.message }}</td>
                        </tr>
                    </tbody>
                </table>
                <p v-if="!rows.length" style="padding:20px">Tidak ada baris dengan status ini.</p>
                <p v-else-if="rows.length > 500" style="padding:12px 20px;color:var(--muted)">Menampilkan 500 baris pertama dari {{ rows.length }}.</p>
            </div>
        </template>

        <div class="form-actions">
            <button type="button" @click="dlg.close()">{{ done ? 'Tutup' : 'Batal' }}</button>
            <button class="primary" type="button" :disabled="busy || !preview || !preview.summary.valid" @click="confirmImport">
                {{ busy && preview ? 'Mengimpor…' : 'Impor ' + (preview?.summary.valid ?? 0) + ' data' }}
            </button>
        </div>
    </dialog>
</template>
