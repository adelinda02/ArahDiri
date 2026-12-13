<?php

namespace Tests\Feature;

use App\Models\TestSession;
use App\Models\User;
use App\Support\SimpleXlsx;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Impor data hasil tes (CSV / Excel): template, pratinjau, duplikat, dan data lama tetap ada. */
class ResultImportTest extends TestCase
{
    use RefreshDatabase;

    private function admin(string $role = 'admin'): User
    {
        $u = User::factory()->create();
        $u->forceFill(['role' => $role])->save();

        return $u;
    }

    /** Jawaban yang menghasilkan IAS (sama dengan TestFlowTest). */
    private function answers(): array
    {
        $v = ['R' => 2, 'I' => 5, 'A' => 4, 'S' => 3, 'E' => 2, 'C' => 1];

        return array_map(fn ($x) => $v[$x[0]], config('riasec.items'));
    }

    private function csv(array $rows, string $delim = ','): UploadedFile
    {
        $h = fopen('php://temp', 'r+');
        foreach ($rows as $r) {
            fputcsv($h, $r, $delim, escape: '');
        }
        rewind($h);

        return UploadedFile::fake()->createWithContent('data.csv', stream_get_contents($h));
    }

    private function sample(): array
    {
        $head = ['jenjang', 'selesai', 'skor_r', 'skor_i', 'skor_a', 'skor_s', 'skor_e', 'skor_c'];
        $ans = [];
        foreach (array_keys(config('riasec.items')) as $no) {
            $head[] = 'jawaban_'.$no;
        }

        return [
            $head,
            ['mhs', '2025-08-17 09:30', '', '', '', '', '', '', ...array_values($this->answers())],      // dari jawaban → IAS
            ['SMA / SMK', '17/08/2025 10:00', 30, 35, 28, 33, 25, 40, ...array_fill(0, 50, '')],          // dari skor
            ['mhs', '2025-08-17 09:30', '', '', '', '', '', '', ...array_values($this->answers())],      // duplikat baris 2
            ['kuliah s9', '2025-08-17', 30, 35, 28, 33, 25, 40, ...array_fill(0, 50, '')],               // jenjang salah
            ['smp', '2025-08-18', 99, 35, 28, 33, 25, 40, ...array_fill(0, 50, '')],                     // skor salah
            ['smp', 'kemarin', 30, 35, 28, 33, 25, 40, ...array_fill(0, 50, '')],                        // tanggal salah
        ];
    }

    public function test_template_downloads(): void
    {
        $this->actingAs($this->admin());
        $x = $this->get('/admin/hasil/impor/template')->assertOk();
        $tmp = tempnam(sys_get_temp_dir(), 'x');
        file_put_contents($tmp, $x->getContent());
        $rows = SimpleXlsx::read($tmp);
        $this->assertSame('jenjang', $rows[0][0]);
        $this->assertSame('jawaban_50', end($rows[0]));

        $this->get('/admin/hasil/impor/template?format=csv')->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    public function test_preview_validates_without_saving(): void
    {
        $this->actingAs($this->admin());
        $r = $this->post('/admin/hasil/impor/pratinjau', ['file' => $this->csv($this->sample())], ['Accept' => 'application/json'])->assertOk();

        $r->assertJsonPath('summary', ['total' => 6, 'valid' => 2, 'duplicate' => 1, 'failed' => 3]);
        $r->assertJsonPath('rows.0.code', 'IAS');
        $r->assertJsonPath('rows.0.date', '2025-08-17 09:30');
        $r->assertJsonPath('rows.2.status', 'duplikat');
        $this->assertDatabaseCount('test_sessions', 0);
    }

    public function test_import_adds_rows_keeps_old_data_and_skips_duplicates(): void
    {
        $admin = $this->admin();
        $student = User::factory()->create();
        $old = TestSession::create(['user_id' => $student->id, 'level_at_test' => 'smp', 'status' => 'completed', 'instrument_version' => 'x', 'current_item' => 50, 'started_at' => now(), 'completed_at' => now()]);
        $old->result()->create(['score_r' => 8, 'score_i' => 8, 'score_a' => 8, 'score_s' => 8, 'score_e' => 8, 'score_c' => 10, 'norm_r' => .2, 'norm_i' => .2, 'norm_a' => .2, 'norm_s' => .2, 'norm_e' => .2, 'norm_c' => .2, 'holland_code' => 'RIA', 'scoring_version' => 'x']);

        $this->actingAs($admin);
        $this->from('/admin/hasil')->post('/admin/hasil/impor', ['file' => $this->csv($this->sample(), ';')])
            ->assertRedirect('/admin/hasil')
            ->assertSessionHas('status', 'Impor selesai: 2 data berhasil diimpor, 1 duplikat dilewati, 3 gagal diproses.');

        $this->assertDatabaseCount('test_results', 3);
        $this->assertDatabaseHas('test_results', ['test_session_id' => $old->id, 'holland_code' => 'RIA']);
        $this->assertDatabaseHas('test_results', ['holland_code' => 'IAS', 'score_i' => 40]);
        $this->assertDatabaseHas('test_sessions', ['level_at_test' => 'mhs', 'completed_at' => '2025-08-17 02:30:00']); // WIB → UTC
        $this->assertDatabaseCount('test_answers', 50);
        $this->assertDatabaseHas('users', ['username' => 'arsip-impor', 'is_active' => false, 'role' => 'user']);

        // Tampil bersama data lama di tabel Data hasil tes.
        $this->get('/admin/hasil')->assertOk()->assertInertia(fn ($p) => $p->where('total', 3));

        // Impor ulang file yang sama: semua duplikat, tidak ada data baru.
        $this->post('/admin/hasil/impor', ['file' => $this->csv($this->sample())])
            ->assertSessionHas('status', 'Impor selesai: 0 data berhasil diimpor, 3 duplikat dilewati, 3 gagal diproses.');
        $this->assertDatabaseCount('test_results', 3);
    }

    public function test_exported_csv_is_recognised_as_duplicate(): void
    {
        $student = User::factory()->create();
        $s = TestSession::create(['user_id' => $student->id, 'level_at_test' => 'smp', 'status' => 'completed', 'instrument_version' => 'x', 'current_item' => 50, 'started_at' => now(), 'completed_at' => now()->subDay()]);
        $s->result()->create(['score_r' => 8, 'score_i' => 8, 'score_a' => 8, 'score_s' => 8, 'score_e' => 8, 'score_c' => 10, 'norm_r' => .2, 'norm_i' => .2, 'norm_a' => .2, 'norm_s' => .2, 'norm_e' => .2, 'norm_c' => .2, 'holland_code' => 'RIA', 'scoring_version' => 'x']);

        $this->actingAs($this->admin());
        $export = $this->get('/admin/hasil/ekspor')->assertOk()->streamedContent();
        $file = UploadedFile::fake()->createWithContent('ekspor.csv', $export);

        $this->post('/admin/hasil/impor/pratinjau', ['file' => $file], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('summary.duplicate', 1)->assertJsonPath('summary.valid', 0);
    }

    public function test_xlsx_with_question_text_headers_and_default_level(): void
    {
        $head = ['Timestamp'];
        foreach (config('riasec.items') as [, $text]) {
            $head[] = $text;
        }
        $body = SimpleXlsx::write(['Sheet1' => [$head, ['05/10/2025 09:19:24', ...array_values($this->answers())]]]);
        $file = UploadedFile::fake()->createWithContent('form.xlsx', $body);

        $this->actingAs($this->admin());
        $this->post('/admin/hasil/impor/pratinjau', ['file' => $file], ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonPath('message', 'Kolom "jenjang" tidak ada di file. Pilih jenjang untuk semua baris terlebih dahulu.');

        $file = UploadedFile::fake()->createWithContent('form.xlsx', $body);
        $this->post('/admin/hasil/impor', ['file' => $file, 'jenjang' => 'mhs'])->assertSessionHas('status');
        $this->assertDatabaseHas('test_results', ['holland_code' => 'IAS']);
        $this->assertDatabaseHas('test_sessions', ['level_at_test' => 'mhs', 'completed_at' => '2025-10-05 02:19:24']);
    }

    public function test_delete_imported_removes_only_imported_rows(): void
    {
        $admin = $this->admin();
        $student = User::factory()->create();
        $old = TestSession::create(['user_id' => $student->id, 'level_at_test' => 'smp', 'status' => 'completed', 'instrument_version' => 'x', 'current_item' => 50, 'started_at' => now(), 'completed_at' => now()]);
        $old->result()->create(['score_r' => 8, 'score_i' => 8, 'score_a' => 8, 'score_s' => 8, 'score_e' => 8, 'score_c' => 10, 'norm_r' => .2, 'norm_i' => .2, 'norm_a' => .2, 'norm_s' => .2, 'norm_e' => .2, 'norm_c' => .2, 'holland_code' => 'RIA', 'scoring_version' => 'x']);

        $this->actingAs($admin);
        $this->post('/admin/hasil/impor', ['file' => $this->csv($this->sample())]);
        $this->get('/admin/hasil')->assertInertia(fn ($p) => $p->where('total', 3)->where('importedCount', 2));

        // Tanpa ketik HAPUS, atau jumlah yang dilihat sudah berubah: tidak ada yang dihapus.
        $this->from('/admin/hasil')->delete('/admin/hasil/impor', ['konfirmasi' => 'hapus', 'jumlah' => 2])->assertSessionHasErrors('konfirmasi');
        $this->from('/admin/hasil')->delete('/admin/hasil/impor', ['konfirmasi' => 'HAPUS', 'jumlah' => 5])->assertSessionHas('error');
        $this->assertDatabaseCount('test_results', 3);

        $this->from('/admin/hasil')->delete('/admin/hasil/impor', ['konfirmasi' => 'HAPUS', 'jumlah' => 2])
            ->assertRedirect('/admin/hasil')
            ->assertSessionHas('status', '2 data hasil impor dihapus. Hasil tes pengguna lain tidak berubah.');

        $this->assertDatabaseCount('test_sessions', 1);
        $this->assertDatabaseCount('test_results', 1);
        $this->assertDatabaseCount('test_answers', 0);
        $this->assertDatabaseHas('test_results', ['test_session_id' => $old->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'results_import_deleted']);
        $this->get('/admin/hasil')->assertInertia(fn ($p) => $p->where('total', 1)->where('importedCount', 0));
    }

    public function test_editor_cannot_delete_imported(): void
    {
        $this->actingAs($this->admin('editor'));
        $this->delete('/admin/hasil/impor', ['konfirmasi' => 'HAPUS', 'jumlah' => 1])->assertForbidden();
    }

    public function test_editor_cannot_import(): void
    {
        $this->actingAs($this->admin('editor'));
        $this->post('/admin/hasil/impor', ['file' => $this->csv($this->sample())])->assertForbidden();
        $this->get('/admin/hasil/impor/template')->assertForbidden();
    }
}
