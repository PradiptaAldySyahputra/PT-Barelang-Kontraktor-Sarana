<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Mitra;
use App\Models\Pengguna;
use App\Models\Spk;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * IMPOR SPK DARI FILE EXCEL.
 *
 * Membaca .xlsx berformat kolom:
 *   A=Tanggal SPK | B=No SPK | C=Nama Pekerjaan | D=Lokasi | E=Nilai
 *
 * Aturan:
 *  - Baris PUNYA nomor SPK  -> valid; duplikat (sudah di DB / sesama file) ditolak.
 *  - Baris TANPA nomor SPK  -> tetap VALID dan boleh dimasukkan; nomor dibuat
 *    otomatis `TANPA-SPK-N` (asal punya pekerjaan + nilai).
 *  - Baris tanpa pekerjaan/nilai dilewati (header, judul bagian, kosong).
 *  - Mitra disimpulkan dari kolom Lokasi; fallback ke mitra default (PLN Batam).
 *
 * Dipakai dalam DUA fase: `analisis()` untuk pratinjau, lalu `simpan()`.
 */
final class ImporSpk
{
    public const KOLOM = [
        'tanggal' => 0,
        'nomor' => 1,
        'pekerjaan' => 2,
        'lokasi' => 3,
        'nilai' => 4,
    ];

    /**
     * Fase 1 — baca file, klasifikasi baris untuk pratinjau.
     *
     * @return array{
     *     bernomor: array<int,array{nomor:string,tanggal:?string,pekerjaan:string,lokasi:string,nilai:float}>,
     *     tanpa_nomor: array<int,array{tanggal:?string,pekerjaan:string,lokasi:string,nilai:float}>,
     *     ditolak: int
     * }
     */
    public static function analisis(string $path): array
    {
        $spreadsheet = IOFactory::load($path);

        $existing = Spk::withTrashed()->pluck('nomor_spk')
            ->map(fn ($n) => self::normalisasi((string) $n))
            ->flip();

        $bernomor = [];
        $tanpaNomor = [];
        $ditolak = 0;
        $seenBerNomor = [];
        $seenTanpa = [];

        // Kunci SPK tanpa nomor yang sudah ada di DB (pekerjaan+nilai).
        $existingTanpa = Spk::withTrashed()
            ->where('nomor_spk', 'like', 'TANPA-SPK-%')
            ->get(['nama_pekerjaan', 'nilai_spk'])
            ->map(fn ($s) => self::normalisasi((string) $s->nama_pekerjaan)
                .'|'.(float) $s->nilai_spk)
            ->flip();

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            foreach ($sheet->toArray() as $i => $r) {
                if ($i === 0) {
                    continue; // header
                }

                $nomor = isset($r[self::KOLOM['nomor']]) ? trim((string) $r[self::KOLOM['nomor']]) : '';
                $pekerjaan = isset($r[self::KOLOM['pekerjaan']]) ? trim((string) $r[self::KOLOM['pekerjaan']]) : '';
                $nilai = $r[self::KOLOM['nilai']] ?? null;

                // Baris tidak valid: tanpa pekerjaan / tanpa nilai / bukan data.
                if ($pekerjaan === '' || $nilai === null) {
                    continue;
                }
                // Baris header/judul yang menyamar (nilai 0 dan pekerjaan == judul kolom).
                if (in_array(mb_strtoupper($pekerjaan), ['NAMA PEKERJAAN'], true)) {
                    continue;
                }

                $row = [
                    'tanggal' => self::tanggal($r[self::KOLOM['tanggal']] ?? null)?->toDateString(),
                    'pekerjaan' => $pekerjaan,
                    'lokasi' => isset($r[self::KOLOM['lokasi']]) ? trim((string) $r[self::KOLOM['lokasi']]) : '',
                    'nilai' => self::nominal($nilai) ?? 0.0,
                ];

                $isTanpa = $nomor === '' || in_array(mb_strtoupper($nomor), ['TANPA SPK', 'TANPA-SPK', 'NO SPK'], true);

                if ($isTanpa) {
                    // Dedup baris tanpa nomor berdasarkan pekerjaan+nilai (dalam file & vs DB).
                    $kunci = self::normalisasi($pekerjaan).'|'.$row['nilai'];
                    if (isset($seenTanpa[$kunci]) || isset($existingTanpa[$kunci])) {
                        $ditolak++;

                        continue;
                    }
                    $seenTanpa[$kunci] = true;
                    $tanpaNomor[] = $row;

                    continue;
                }

                $kunci = self::normalisasi($nomor);

                if (isset($seenBerNomor[$kunci]) || isset($existing[$kunci])) {
                    $ditolak++;

                    continue;
                }
                $seenBerNomor[$kunci] = true;
                $bernomor[] = ['nomor' => $nomor] + $row;
            }
        }

        return [
            'bernomor' => $bernomor,
            'tanpa_nomor' => $tanpaNomor,
            'ditolak' => $ditolak,
        ];
    }

    /**
     * Fase 2 — simpan hasil analisis ke DB.
     *
     * @return array{berhasil:int, tanpa_nomor_masuk:int}
     */
    public static function simpan(array $analisis): array
    {
        $berhasil = 0;
        $tanpaMasuk = 0;

        foreach ($analisis['bernomor'] as $row) {
            self::buatSpk($row['nomor'], $row);
            $berhasil++;
        }

        foreach ($analisis['tanpa_nomor'] as $row) {
            $nomor = self::nomorTanpaSelanjutnya();
            self::buatSpk($nomor, $row);
            $tanpaMasuk++;
        }

        return [
            'berhasil' => $berhasil,
            'tanpa_nomor_masuk' => $tanpaMasuk,
            'ditolak' => $analisis['ditolak'] ?? 0,
        ];
    }

    private static function buatSpk(string $nomor, array $row): void
    {
        $mitraId = self::deteksiMitra($row['lokasi']);

        Spk::create([
            'nomor_spk' => $nomor,
            'tanggal_spk' => $row['tanggal'],
            'nama_pekerjaan' => $row['pekerjaan'],
            'lokasi' => $row['lokasi'] ?: null,
            'nilai_spk' => $row['nilai'],
            'mitra_id' => $mitraId,
            'status_spk' => 'berjalan',
            'status_tagihan' => 'belum_ditagihkan',
            'dibuat_oleh' => self::penggunaDefault(),
        ]);
    }

    private static function nomorTanpaSelanjutnya(): string
    {
        $tertinggi = (int) Spk::withTrashed()
            ->where('nomor_spk', 'like', 'TANPA-SPK-%')
            ->get('nomor_spk')
            ->map(fn ($s) => (int) mb_substr($s->nomor_spk, mb_strlen('TANPA-SPK-')))
            ->max();

        return 'TANPA-SPK-'.($tertinggi + 1);
    }

    private static function normalisasi(string $n): string
    {
        return preg_replace('/^0+/', '', mb_strtoupper(str_replace(' ', '', trim($n))));
    }

    private static function tanggal(mixed $v): ?Carbon
    {
        if ($v instanceof \DateTimeInterface) {
            return Carbon::instance($v);
        }
        if (is_string($v) && $v !== '') {
            try {
                return Carbon::parse($v);
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    /**
     * Parse nominal; format "Rp 5,565,000" / "5565000" / "5.565.000".
     */
    private static function nominal(mixed $nilai): ?float
    {
        if ($nilai instanceof \Stringable) {
            $nilai = (string) $nilai;
        }
        if (is_int($nilai) || is_float($nilai)) {
            return (float) $nilai;
        }
        if (! is_string($nilai)) {
            return null;
        }

        $s = trim($nilai);
        if ($s === '') {
            return null;
        }

        // Hapus simbol & spasi, lalu seragamkan desimal.
        $bersih = preg_replace('/[^0-9.,-]/', '', $s);
        if ($bersih === null || $bersih === '') {
            return null;
        }

        // Deteksi format ribuan: kalau ada titik & koma, atau dua koma → titik ribuan.
        $angka = null;
        if (str_contains($bersih, '.') && str_contains($bersih, ',')) {
            $angka = (float) str_replace(',', '', $bersih); // 5.565,000 -> 5565000
        } elseif (substr_count($bersih, ',') >= 2) {
            $angka = (float) str_replace(',', '', $bersih); // 5,565,000
        } elseif (str_contains($bersih, ',')) {
            $angka = (float) str_replace(',', '.', $bersih); // 5565,5 -> 5565.5
        } else {
            $angka = (float) $bersih;
        }

        return $angka;
    }

    private static function deteksiMitra(string $lokasi): int
    {
        if (str_contains(mb_strtoupper($lokasi), 'PLN')) {
            return Mitra::firstOrCreate(
                ['nama' => 'PT PLN Batam'],
                ['kategori' => 'mitra'],
            )->id;
        }

        if (preg_match('/^[^\/]+/', $lokasi, $m)) {
            $nama = trim($m[0]);
            if ($nama !== '') {
                $mitra = Mitra::firstOrCreate(
                    ['nama' => $nama],
                    ['kategori' => 'mitra'],
                );

                return $mitra->id;
            }
        }

        return Mitra::firstOrCreate(
            ['nama' => 'PT PLN Batam'],
            ['kategori' => 'mitra'],
        )->id;
    }

    private static function penggunaDefault(): int
    {
        $user = Pengguna::query()->where('peran', 'admin')->orderBy('id')->first();

        if ($user === null) {
            $user = Pengguna::create([
                'nama' => 'Admin BKS',
                'email' => 'admin-impor@bks.test',
                'password' => bcrypt('rahasia'),
                'peran' => 'admin',
            ]);
        }

        return $user->id;
    }
}
