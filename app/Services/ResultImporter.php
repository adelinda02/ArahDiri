<?php

namespace App\Services;

use App\Models\User;
use App\Support\Riasec;
use App\Support\SimpleXlsx;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Impor data hasil tes periode sebelumnya (CSV / .xlsx) ke tabel hasil yang sudah ada.
 *
 * - Hanya MENAMBAH baris baru (test_sessions + test_results, dan test_answers bila ada jawaban per butir).
 *   Data lama tidak pernah diubah atau dihapus.
 * - Skor dihitung dengan RiasecScorer / rumus yang sama dengan tes biasa.
 * - Duplikat dikenali lewat ID sesi deterministik dari isi baris (jenjang + waktu selesai + jawaban/skor),
 *   jadi file yang sama diimpor dua kali tidak menggandakan data. Baris dari file Ekspor CSV ArahDiri
 *   (kolom id_acak) yang sudah ada di sistem juga terdeteksi sebagai duplikat.
 * - Semua hasil impor disimpan di satu akun penampung nonaktif ("Arsip impor hasil tes"),
 *   karena setiap sesi tes wajib punya pemilik. Akun ini tidak bisa masuk dan tidak dihitung sebagai pengguna aktif.
 */
class ResultImporter
{
    public const MAX_ROWS = 5000;

    /** Akun penampung hasil impor. Username memakai "-" yang tidak bisa dipakai saat mendaftar. */
    public const HOLDER_USERNAME = 'arsip-impor';

    /** Zona waktu tanggal di file (WIB). Database menyimpan UTC. */
    public const SOURCE_TZ = 'Asia/Jakarta';

    public function __construct(private RiasecScorer $scorer) {}

    /** Kolom template, dalam urutan. */
    public static function templateHeader(): array
    {
        $head = ['jenjang', 'selesai'];
        foreach (Riasec::ORDER as $d) {
            $head[] = 'skor_'.$d;
        }
        foreach (array_keys(config('riasec.items')) as $no) {
            $head[] = 'jawaban_'.$no;
        }

        return $head;
    }

    /**
     * Baca file lalu periksa setiap baris tanpa menyimpan apa pun.
     *
     * @return array{rows: list<array>, summary: array{total:int, valid:int, duplicate:int, failed:int}, source: string}
     */
    public function analyze(string $path, string $originalName, ?string $defaultLevel = null): array
    {
        $table = $this->readTable($path, $originalName);
        $header = array_shift($table) ?? [];
        $cols = $this->mapColumns($header);

        if ($cols['date'] === null) {
            throw new RuntimeException('Kolom tanggal selesai tidak ditemukan. Pakai kolom "selesai" seperti di template.');
        }
        if (! $cols['answers'] && count($cols['scores']) < 6) {
            throw new RuntimeException('Kolom skor (skor_r sampai skor_c) atau jawaban (jawaban_1 sampai jawaban_50) tidak ditemukan. Sesuaikan dengan template.');
        }
        if ($cols['level'] === null && ! $defaultLevel) {
            throw new RuntimeException('Kolom "jenjang" tidak ada di file. Pilih jenjang untuk semua baris terlebih dahulu.');
        }

        // Hilangkan baris kosong di akhir/tengah file.
        $lines = [];
        foreach ($table as $i => $row) {
            if (implode('', array_map(fn ($v) => trim((string) $v), $row)) !== '') {
                $lines[$i + 2] = $row; // nomor baris seperti di Excel (baris 1 = judul kolom)
            }
        }
        if (count($lines) > self::MAX_ROWS) {
            throw new RuntimeException('File berisi '.count($lines).' baris. Maksimal '.self::MAX_ROWS.' baris sekali impor; pecah file menjadi beberapa bagian.');
        }

        $parsed = [];
        foreach ($lines as $no => $row) {
            $parsed[] = $this->parseRow($no, $row, $cols, $defaultLevel);
        }

        // Cek duplikat: di dalam file, dengan data impor sebelumnya, dan dengan data yang diekspor dari sistem.
        $ids = array_values(array_filter(array_column($parsed, 'session_id')));
        $existing = [];
        foreach (array_chunk($ids, 500) as $chunk) {
            foreach (DB::table('test_sessions')->whereIn('id', $chunk)->pluck('id') as $id) {
                $existing[$id] = true;
            }
        }
        $rids = array_filter(array_column($parsed, 'rid'));
        $knownRids = $rids ? $this->existingRids($rids) : [];

        $seen = [];
        $summary = ['total' => count($parsed), 'valid' => 0, 'duplicate' => 0, 'failed' => 0];
        foreach ($parsed as &$p) {
            if ($p['status'] === 'ok') {
                if (isset($existing[$p['session_id']]) || ($p['rid'] && isset($knownRids[$p['rid']]))) {
                    $p['status'] = 'duplikat';
                    $p['message'] = 'Data ini sudah ada di sistem.';
                } elseif (isset($seen[$p['session_id']])) {
                    $p['status'] = 'duplikat';
                    $p['message'] = 'Sama dengan baris '.$seen[$p['session_id']].' di file ini.';
                } else {
                    $seen[$p['session_id']] = $p['row'];
                }
            }
            $summary[match ($p['status']) { 'ok' => 'valid', 'duplikat' => 'duplicate', default => 'failed' }]++;
        }
        unset($p);

        return ['rows' => $parsed, 'summary' => $summary, 'source' => $cols['answers'] ? (count($cols['scores']) === 6 ? 'campuran' : 'jawaban') : 'skor'];
    }

    /**
     * Simpan baris yang valid dan belum ada.
     *
     * @return array{imported:int, duplicate:int, failed:int}
     */
    public function import(string $path, string $originalName, ?string $defaultLevel = null): array
    {
        $a = $this->analyze($path, $originalName, $defaultLevel);
        $valid = array_values(array_filter($a['rows'], fn ($r) => $r['status'] === 'ok'));
        $imported = 0;

        if ($valid) {
            DB::transaction(function () use ($valid, &$imported) {
                $holder = $this->holderId();
                $now = now();
                foreach (array_chunk($valid, 200) as $chunk) {
                    // Cek ulang di dalam transaksi supaya dua impor bersamaan tidak menggandakan data.
                    $taken = DB::table('test_sessions')->whereIn('id', array_column($chunk, 'session_id'))->pluck('id')->flip();
                    $chunk = array_values(array_filter($chunk, fn ($r) => ! isset($taken[$r['session_id']])));
                    if (! $chunk) {
                        continue;
                    }

                    DB::table('test_sessions')->insert(array_map(fn ($r) => [
                        'id' => $r['session_id'], 'user_id' => $holder, 'level_at_test' => $r['level'], 'status' => 'completed',
                        'instrument_version' => config('arahdiri.instrument_version'), 'current_item' => count(config('riasec.items')),
                        'started_at' => $r['completed_at'], 'completed_at' => $r['completed_at'],
                        'created_at' => $r['completed_at'], 'updated_at' => $now,
                    ], $chunk));

                    DB::table('test_results')->insert(array_map(function ($r) use ($now) {
                        $row = ['test_session_id' => $r['session_id']];
                        foreach (Riasec::ORDER as $d) {
                            $row['score_'.$d] = $r['raw'][$d];
                        }
                        foreach (Riasec::ORDER as $d) {
                            $row['norm_'.$d] = $r['norm'][$d];
                        }

                        return $row + ['holland_code' => $r['code'], 'scoring_version' => config('arahdiri.scoring_version'), 'created_at' => $now, 'updated_at' => $now];
                    }, $chunk));

                    $answers = [];
                    foreach ($chunk as $r) {
                        foreach ($r['answers'] ?? [] as $no => $v) {
                            $answers[] = ['test_session_id' => $r['session_id'], 'item_no' => $no, 'value' => $v, 'created_at' => $now, 'updated_at' => $now];
                        }
                    }
                    foreach (array_chunk($answers, 1000) as $part) {
                        DB::table('test_answers')->insert($part);
                    }
                    $imported += count($chunk);
                }
            });
        }

        $s = $a['summary'];

        return ['imported' => $imported, 'duplicate' => $s['duplicate'] + ($s['valid'] - $imported), 'failed' => $s['failed']];
    }

    // ------------------------------------------------------------------ baca file

    /** @return list<list<string>> */
    private function readTable(string $path, string $name): array
    {
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if ($ext === 'xlsx') {
            $rows = SimpleXlsx::read($path);
        } elseif (in_array($ext, ['csv', 'txt'], true)) {
            $rows = $this->readCsv($path);
        } else {
            throw new RuntimeException('Format file tidak didukung. Gunakan .csv atau .xlsx.');
        }
        if (count($rows) < 2) {
            throw new RuntimeException('File kosong atau hanya berisi judul kolom.');
        }

        return $rows;
    }

    /** CSV dengan pemisah koma, titik koma (Excel Indonesia), atau tab. */
    private function readCsv(string $path): array
    {
        $text = (string) file_get_contents($path);
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
        if (! mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
        }
        $first = strtok($text, "\n") ?: '';
        $delims = [',' => substr_count($first, ','), ';' => substr_count($first, ';'), "\t" => substr_count($first, "\t")];
        arsort($delims);
        $delim = array_key_first($delims);

        $h = fopen('php://temp', 'r+');
        fwrite($h, $text);
        rewind($h);
        $rows = [];
        while (($r = fgetcsv($h, null, $delim, '"', '')) !== false) {
            if ($r === [null]) {
                continue;
            }
            $rows[] = array_map(fn ($v) => (string) $v, $r);
        }
        fclose($h);

        return $rows;
    }

    // ------------------------------------------------------------------ kolom

    /**
     * Kenali kolom dari judulnya. Selain nama di template, judul pertanyaan asli (mis. dari Google Form)
     * juga dikenali sebagai kolom jawaban butir.
     */
    private function mapColumns(array $header): array
    {
        $key = fn ($s) => preg_replace('/[^a-z0-9]+/', '_', trim(mb_strtolower((string) $s)), -1);
        $cols = ['level' => null, 'date' => null, 'rid' => null, 'scores' => [], 'answers' => []];

        $itemText = [];
        foreach (config('riasec.items') as $no => [, $text]) {
            $itemText[$no] = $this->plain($text);
        }

        foreach ($header as $i => $raw) {
            $k = trim($key($raw), '_');
            if (in_array($k, ['jenjang', 'level', 'jenjang_saat_tes'], true)) {
                $cols['level'] ??= $i;
            } elseif (in_array($k, ['selesai', 'tanggal', 'tanggal_selesai', 'tanggal_tes', 'waktu', 'completed_at', 'timestamp'], true)) {
                $cols['date'] ??= $i;
            } elseif ($k === 'id_acak') {
                $cols['rid'] ??= $i;
            } elseif (preg_match('/^skor_([riasec])$/', $k, $m)) {
                $cols['scores'][$m[1]] ??= $i;
            } elseif (preg_match('/^jawaban_(\d{1,2})$/', $k, $m) && isset($itemText[(int) $m[1]])) {
                $cols['answers'][(int) $m[1]] ??= $i;
            } else {
                // Judul berupa teks pertanyaan: cocokkan dengan teks butir (toleran beda ejaan kecil).
                $p = $this->plain(preg_split('/\R/', (string) $raw)[0] ?? '');
                if (strlen($p) < 20) {
                    continue;
                }
                foreach ($itemText as $no => $t) {
                    if (isset($cols['answers'][$no])) {
                        continue;
                    }
                    if ($p === $t || (similar_text($p, $t, $pct) && $pct >= 92)) {
                        $cols['answers'][$no] = $i;
                        break;
                    }
                }
            }
        }

        // Jawaban hanya dipakai bila lengkap untuk semua butir.
        if (count($cols['answers']) !== count($itemText)) {
            $cols['answers'] = [];
        }

        return $cols;
    }

    private function plain(string $s): string
    {
        return preg_replace('/[^a-z0-9]/', '', mb_strtolower($s));
    }

    // ------------------------------------------------------------------ baris

    private function parseRow(int $no, array $row, array $cols, ?string $defaultLevel): array
    {
        $get = fn (?int $i) => $i === null ? '' : trim((string) ($row[$i] ?? ''));
        $out = ['row' => $no, 'status' => 'gagal', 'message' => '', 'level' => null, 'level_label' => '', 'completed_at' => null,
            'date_label' => $get($cols['date']), 'code' => '', 'session_id' => null, 'rid' => $get($cols['rid']) ?: null];
        $fail = fn (string $msg) => ['message' => $msg] + $out;

        $levelRaw = $get($cols['level']);
        $level = $levelRaw === '' ? $defaultLevel : $this->level($levelRaw);
        if (! $level) {
            return $fail($levelRaw === '' ? 'Jenjang kosong.' : "Jenjang “{$levelRaw}” tidak dikenal (pakai smp, sma_smk, atau mhs).");
        }
        $out['level'] = $level;
        $out['level_label'] = config('arahdiri.levels.'.$level);

        $date = $this->date($get($cols['date']));
        if (! $date) {
            return $fail($get($cols['date']) === '' ? 'Tanggal selesai kosong.' : 'Format tanggal “'.$get($cols['date']).'” tidak dikenali (contoh: 2025-08-17 09:30).');
        }
        if ($date->isFuture()) {
            return $fail('Tanggal selesai ada di masa depan.');
        }
        $out['completed_at'] = $date->format('Y-m-d H:i:s');
        $out['date_label'] = $date->copy()->setTimezone(self::SOURCE_TZ)->format('Y-m-d H:i');

        // Jawaban per butir dipakai bila diisi; baris tanpa jawaban sama sekali memakai kolom skor (bila ada).
        $hasAnswers = $cols['answers'] && implode('', array_map(fn ($i) => $get($i), $cols['answers'])) !== '';
        if ($cols['answers'] && ! $hasAnswers && count($cols['scores']) < 6) {
            return $fail('Jawaban per butir kosong.');
        }

        if ($hasAnswers) {
            $answers = [];
            $bad = [];
            foreach ($cols['answers'] as $item => $i) {
                $v = $get($i);
                if (preg_match('/^[1-5](\.0+)?$/', $v)) {
                    $answers[$item] = (int) $v;
                } else {
                    $bad[] = $item;
                }
            }
            if ($bad) {
                return $fail('Jawaban butir '.implode(', ', array_slice($bad, 0, 5)).(count($bad) > 5 ? ', …' : '').' kosong atau bukan angka 1–5.');
            }
            ksort($answers);
            $s = $this->scorer->score($answers);
            $raw = $s['raw'];
            $norm = $s['norm'];
            $code = $s['code'];
            $fingerprint = 'a:'.implode(',', $answers);
            $out['answers'] = $answers;
        } else {
            $per = [];
            foreach (config('riasec.items') as [$dim]) {
                $per[strtolower($dim)] = ($per[strtolower($dim)] ?? 0) + 1;
            }
            $max = config('riasec.max');
            $raw = [];
            foreach (Riasec::ORDER as $d) {
                $v = $get($cols['scores'][$d]);
                $hi = (int) $max[strtoupper($d)];
                if (! preg_match('/^\d+(\.0+)?$/', $v) || (int) $v < $per[$d] || (int) $v > $hi) {
                    return $fail('Skor '.strtoupper($d)." “{$v}” tidak sah (harus angka bulat {$per[$d]}–{$hi}).");
                }
                $raw[$d] = (int) $v;
            }
            // Rumus sama dengan RiasecScorer: skor mentah dibagi skor maksimum dimensi.
            $norm = [];
            foreach (Riasec::ORDER as $d) {
                $norm[$d] = round($raw[$d] / $max[strtoupper($d)], 4);
            }
            $code = Riasec::hollandCode($norm, $raw);
            $fingerprint = 's:'.implode(',', $raw);
        }

        $out['raw'] = $raw;
        $out['norm'] = $norm;
        $out['code'] = $code;
        $out['session_id'] = $this->sessionId($level.'|'.$out['completed_at'].'|'.$fingerprint);
        $out['status'] = 'ok';

        return $out;
    }

    private function level(string $v): ?string
    {
        $k = mb_strtolower(trim($v));
        $levels = config('arahdiri.levels');
        if (isset($levels[$k])) {
            return $k;
        }
        foreach ($levels as $code => $label) {
            if ($k === mb_strtolower($label)) {
                return $code;
            }
        }
        $p = preg_replace('/[^a-z0-9]/', '', $k);

        return match (true) {
            str_contains($p, 'smp') || str_contains($p, 'mts') => 'smp',
            str_contains($p, 'sma') || str_contains($p, 'smk') || $p === 'ma' => 'sma_smk',
            in_array($p, ['mhs', 'mahasiswa', 'kuliah', 'd3', 'd4', 's1', 's2', 's3'], true) || str_contains($p, 'mahasiswa') => 'mhs',
            default => null,
        };
    }

    /** Tanggal dari file (WIB) → UTC. Menerima 2025-08-17[ 09:30[:00]], 17/08/2025[ 09:30[:00]], dan angka tanggal Excel. */
    private function date(string $v): ?Carbon
    {
        if ($v === '') {
            return null;
        }
        if (is_numeric($v) && (float) $v > 20000 && (float) $v < 80000) {
            $secs = (int) round(((float) $v - 25569) * 86400);

            return Carbon::createFromTimestamp($secs, 'UTC')->shiftTimezone(self::SOURCE_TZ)->utc();
        }
        $v = preg_replace('/\s+/', ' ', str_replace('T', ' ', $v));
        foreach (['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d', 'd/m/Y H:i:s', 'd/m/Y H:i', 'd/m/Y', 'd-m-Y H:i:s', 'd-m-Y H:i', 'd-m-Y'] as $f) {
            try {
                $d = Carbon::createFromFormat('!'.$f, $v, self::SOURCE_TZ);
            } catch (Throwable) {
                continue;
            }
            $errors = Carbon::getLastErrors();
            if ($d && ! ($errors['warning_count'] ?? 0) && ! ($errors['error_count'] ?? 0)) {
                return $d->utc();
            }
        }

        return null;
    }

    /** UUID tetap dari isi baris: baris yang sama selalu menghasilkan ID sesi yang sama. */
    private function sessionId(string $fingerprint): string
    {
        $h = substr(sha1('arahdiri-impor-hasil|'.$fingerprint), 0, 32);
        $h[12] = '5';
        $h[16] = dechex((hexdec($h[16]) & 0x3) | 0x8);

        return substr($h, 0, 8).'-'.substr($h, 8, 4).'-'.substr($h, 12, 4).'-'.substr($h, 16, 4).'-'.substr($h, 20, 12);
    }

    /**
     * ID acak dari data yang sudah ada dan cocok dengan file. Rumusnya mengikuti nilai yang benar-benar tampil
     * di halaman Data hasil tes dan Ekspor CSV: query di sana memilih `r.*` setelah `s.id`, sehingga kolom `id`
     * berisi ID baris test_results.
     */
    private function existingRids(array $rids): array
    {
        $want = array_flip($rids);
        $found = [];
        DB::table('test_results')->select('id')->orderBy('id')->chunk(2000, function ($rows) use ($want, &$found) {
            foreach ($rows as $r) {
                $rid = substr(hash_hmac('sha256', (string) $r->id, (string) config('app.key')), 0, 12);
                if (isset($want[$rid])) {
                    $found[$rid] = true;
                }
            }
        });

        return $found;
    }

    /** Jumlah hasil tes hasil impor (semuanya milik akun arsip-impor). */
    public static function importedCount(): int
    {
        $id = DB::table('users')->where('username', self::HOLDER_USERNAME)->value('id');

        return $id ? DB::table('test_sessions')->where('user_id', $id)->count() : 0;
    }

    /**
     * Hapus semua hasil tes hasil impor. Hanya sesi milik akun arsip-impor yang dihapus;
     * jawaban, hasil, dan rekomendasinya ikut terhapus lewat foreign key cascade.
     * Hasil tes pengguna asli tidak tersentuh.
     */
    public function deleteImported(): int
    {
        $id = DB::table('users')->where('username', self::HOLDER_USERNAME)->value('id');

        return $id ? DB::transaction(fn () => DB::table('test_sessions')->where('user_id', $id)->delete()) : 0;
    }

    private function holderId(): int
    {
        $id = DB::table('users')->where('username', self::HOLDER_USERNAME)->value('id');
        if ($id) {
            return (int) $id;
        }

        return (int) User::query()->forceCreate([
            'name' => 'Arsip impor hasil tes',
            'username' => self::HOLDER_USERNAME,
            'email' => self::HOLDER_USERNAME.'@arahdiri.invalid',
            'phone' => self::HOLDER_USERNAME,
            'password' => Hash::make(Str::random(48)),
            'role' => 'user',
            'level' => 'mhs',
            'is_active' => false,
        ])->id;
    }
}
