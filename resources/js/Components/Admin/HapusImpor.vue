<script setup>
// Hapus semua data hasil tes hasil impor (milik akun arsip-impor). Hasil tes pengguna asli tidak tersentuh.
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import Icon from '../Icon.vue';

const props = defineProps({ count: Number });

const dlg = ref(null);
const typed = ref('');
const busy = ref(false);
const error = ref('');

function open() {
    typed.value = ''; error.value = '';
    dlg.value.showModal();
}

function remove() {
    if (typed.value !== 'HAPUS') return;
    busy.value = true; error.value = '';
    router.delete('/admin/hasil/impor', {
        data: { konfirmasi: typed.value, jumlah: props.count },
        preserveScroll: true,
        onSuccess: (page) => {
            const f = page.props.flash || {};
            if (f.error) { error.value = f.error; return; }
            dlg.value.close();
        },
        onError: (e) => { error.value = Object.values(e)[0] || 'Penghapusan gagal.'; },
        onFinish: () => { busy.value = false; },
    });
}
</script>

<template>
    <button v-if="count > 0" type="button" style="padding:11px 16px;border:1px solid #efc7c7;border-radius:10px;color:#a83232" @click="open">Hapus Data Impor</button>

    <dialog ref="dlg" aria-labelledby="del-imp-title">
        <div class="dialog-head">
            <div><span class="eyebrow">Data hasil tes</span><h2 id="del-imp-title">Hapus data hasil impor</h2></div>
            <button type="button" class="quiet" aria-label="Tutup" @click="dlg.close()"><Icon name="x" :size="16" /></button>
        </div>

        <p class="notice">
            Ada <b>{{ (count ?? 0).toLocaleString('id-ID') }} data hasil tes</b> yang masuk lewat <b>Impor Data</b>.
            Semuanya akan dihapus permanen, termasuk jawaban dan skornya. Hasil tes dari pengguna yang mengerjakan tes di website <b>tidak ikut terhapus</b>.
            Penghapusan ini tidak bisa dibatalkan, jadi Ekspor CSV dulu bila masih butuh salinannya.
        </p>

        <div class="field" style="margin-top:18px">
            <label for="del-imp-confirm">Ketik <b>HAPUS</b> untuk mengonfirmasi</label>
            <input id="del-imp-confirm" v-model="typed" autocomplete="off" :disabled="busy">
        </div>

        <p v-if="error" class="error" role="alert">{{ error }}</p>

        <div class="form-actions">
            <button type="button" @click="dlg.close()">Batal</button>
            <button class="primary" type="button" style="background:#a83232;border-color:#a83232" :disabled="busy || typed !== 'HAPUS'" @click="remove">
                {{ busy ? 'Menghapus…' : 'Hapus ' + (count ?? 0) + ' data' }}
            </button>
        </div>
    </dialog>
</template>
