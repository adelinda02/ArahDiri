<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\ResultImporter;
use App\Support\SimpleXlsx;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Impor data hasil tes periode sebelumnya (fitur tambahan halaman Data hasil tes).
 * Alurnya: unduh template → unggah file → pratinjau & validasi → konfirmasi impor.
 */
class ResultImportController extends Controller
{
    public function __construct(private ResultImporter $importer) {}

    public function template(Request $request): Response
    {
        $head = ResultImporter::templateHeader();

        if ($request->query('format') === 'csv') {
            $csv = fopen('php://temp', 'r+');
            fwrite($csv, "\xEF\xBB\xBF");
            fputcsv($csv, $head, escape: '');
            rewind($csv);

            return response(stream_get_contents($csv), 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="template-impor-hasil-tes.csv"',
            ]);
        }

        $items = config('riasec.items');
        $example = ['mhs', '2025-08-17 09:30'];
        $guide = [
            ['Petunjuk impor data hasil tes ArahDiri'],
            [''],
            ['Isi data di lembar "Data". Satu baris = satu hasil tes. Jangan ubah judul kolom di baris pertama.'],
            [''],
            ['Kolom', 'Wajib?', 'Isi'],
            ['jenjang', 'Ya*', 'smp, sma_smk, atau mhs. (*Boleh dikosongkan bila memilih jenjang untuk semua baris saat impor.)'],
            ['selesai', 'Ya', 'Tanggal & jam selesai tes (WIB), contoh 2025-08-17 09:30 atau 17/08/2025 09:30.'],
            ['jawaban_1 … jawaban_'.count($items), 'Pilihan 1', 'Jawaban tiap butir, angka 1–5. Bila diisi lengkap, skor dihitung otomatis seperti tes biasa.'],
            ['skor_r … skor_c', 'Pilihan 2', 'Bila jawaban per butir tidak ada: skor mentah per dimensi. R, I, A, S, E = 8–40; C = 10–50.'],
            [''],
            ['Isi salah satu: jawaban lengkap ATAU skor. Kode Holland dihitung otomatis oleh sistem.'],
            ['Data yang sudah pernah diimpor (atau sudah ada di sistem) otomatis ditandai duplikat dan tidak dimasukkan lagi.'],
            ['File hasil "Ekspor CSV" dari halaman Data hasil tes juga bisa diimpor.'],
            [''],
            ['Contoh baris (jawaban lengkap):'],
            [...$example, '', '', '', '', '', '', ...array_fill(0, count($items), 4)],
            ['Contoh baris (hanya skor):'],
            [...$example, 30, 35, 28, 33, 25, 40],
        ];

        $body = SimpleXlsx::write(['Data' => [$head], 'Petunjuk' => $guide]);

        return response($body, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="template-impor-hasil-tes.xlsx"',
        ]);
    }

    /** Pratinjau: baca & validasi file, tidak menyimpan apa pun. */
    public function preview(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        try {
            $a = $this->importer->analyze($data['file']->getRealPath(), $data['file']->getClientOriginalName(), $data['jenjang'] ?? null);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'summary' => $a['summary'],
            'source' => $a['source'],
            'rows' => array_map(fn ($r) => [
                'row' => $r['row'], 'status' => $r['status'], 'message' => $r['message'],
                'level' => $r['level_label'], 'date' => $r['date_label'], 'code' => $r['code'],
            ], $a['rows']),
        ]);
    }

    /** Konfirmasi: file yang sama diperiksa ulang, lalu hanya baris valid & belum ada yang ditambahkan. */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        @set_time_limit(300);
        try {
            $r = $this->importer->import($data['file']->getRealPath(), $data['file']->getClientOriginalName(), $data['jenjang'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('error', 'Impor gagal: '.$e->getMessage());
        }
        AuditLog::record('results_imported', $request->user()->id, meta: $r + ['file' => mb_substr($data['file']->getClientOriginalName(), 0, 120)]);

        return back()->with('status', "Impor selesai: {$r['imported']} data berhasil diimpor, {$r['duplicate']} duplikat dilewati, {$r['failed']} gagal diproses.");
    }

    /** Hapus semua data hasil impor. Admin harus mengetik HAPUS dan jumlah yang dilihat harus masih sama. */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'konfirmasi' => ['required', 'in:HAPUS'],
            'jumlah' => ['required', 'integer', 'min:1'],
        ], ['konfirmasi.in' => 'Ketik HAPUS untuk mengonfirmasi.'], ['konfirmasi' => 'konfirmasi']);

        if ((int) $request->input('jumlah') !== ResultImporter::importedCount()) {
            return back()->with('error', 'Jumlah data impor sudah berubah. Muat ulang halaman lalu coba lagi.');
        }

        $n = $this->importer->deleteImported();
        AuditLog::record('results_import_deleted', $request->user()->id, meta: ['count' => $n]);

        return back()->with('status', "{$n} data hasil impor dihapus. Hasil tes pengguna lain tidak berubah.");
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'file' => ['required', 'file', 'max:10240', function ($attr, $file, $fail) {
                if (! in_array(strtolower($file->getClientOriginalExtension()), ['csv', 'txt', 'xlsx'], true)) {
                    $fail('File harus berformat .csv atau .xlsx.');
                }
            }],
            'jenjang' => ['nullable', Rule::in(array_keys(config('arahdiri.levels')))],
        ], [], ['file' => 'file', 'jenjang' => 'jenjang']);
    }
}
