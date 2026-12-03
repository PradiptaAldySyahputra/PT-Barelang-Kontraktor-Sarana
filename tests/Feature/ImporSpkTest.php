<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Spk;
use App\Support\ImporSpk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/**
 * IMPOR SPK DARI FILE EXCEL (dua fase: analisis → simpan).
 *
 * - Baca SEMUA sheet.
 * - Bernomor: duplikat (DB / sesama file) ditolak.
 * - Tanpa nomor (TANPA-SPK): tetap masuk, diberi nomor otomatis.
 */
class ImporSpkTest extends TestCase
{
    use RefreshDatabase;

    private function buatFile(array $baris, ?array $sheet2 = null): string
    {
        $ss = new Spreadsheet;
        $ss->getActiveSheet()->fromArray(array_merge([
            ['Tanggal SPK', 'No SPK', 'Nama Pekerjaan', 'Lokasi', 'Nilai'],
        ], $baris), null, 'A1');

        if ($sheet2 !== null) {
            $s2 = $ss->createSheet();
            $s2->setTitle('Sheet2');
            $s2->fromArray(array_merge([
                ['Tanggal SPK', 'No SPK', 'Nama Pekerjaan', 'Lokasi', 'Nilai'],
            ], $sheet2), null, 'A1');
        }

        $path = tempnam(sys_get_temp_dir(), 'impor').'.xlsx';
        (new Xlsx($ss))->save($path);

        return $path;
    }

    public function test_analisis_memisahkan_bernomor_tanpa_nomor_dan_ditolak(): void
    {
        Spk::factory()->create(['nomor_spk' => '0009.SPK/DAN.01.03/PLNBATAM020300/2026']);

        $file = $this->buatFile([
            ['2026-01-05', '0009.SPK/DAN.01.03/PLNBATAM020300/2026', 'Pekerjaan A', 'Batam', 1000000], // duplikat DB
            ['2026-02-10', '0111.SPK/DAN.01.03/PLNBATAM020300/2026', 'Pekerjaan B', 'PT Mitra Contoh / KK X', 2000000],
            ['TANPA SPK', null, 'Bahan Bakar', null, 500000], // tanpa nomor
        ]);

        $a = ImporSpk::analisis($file);

        $this->assertCount(1, $a['bernomor']);      // 0111
        $this->assertCount(1, $a['tanpa_nomor']);   // Bahan Bakar
        $this->assertSame(1, $a['ditolak']);        // 0009 duplikat
    }

    public function test_simpan_memasukkan_bernomor_dan_tanpa_nomor(): void
    {
        $file = $this->buatFile([
            ['2026-02-10', '0111.SPK/DAN.01.03/PLNBATAM020300/2026', 'Pekerjaan B', 'PT Mitra Contoh / KK X', 2000000],
            ['TANPA SPK', null, 'Bahan Bakar', null, 500000],
        ]);

        $a = ImporSpk::analisis($file);
        $hasil = ImporSpk::simpan($a);

        $this->assertSame(1, $hasil['berhasil']);
        $this->assertSame(1, $hasil['tanpa_nomor_masuk']);

        $this->assertDatabaseHas('spk', ['nomor_spk' => '0111.SPK/DAN.01.03/PLNBATAM020300/2026']);
        $this->assertDatabaseHas('spk', ['nomor_spk' => 'TANPA-SPK-1', 'nama_pekerjaan' => 'Bahan Bakar']);
    }

    public function test_dedup_lintas_sheet(): void
    {
        $file = $this->buatFile(
            [
                ['2026-01-01', '0200.SPK/DAN.01.03/PLNBATAM020300/2026', 'Pekerjaan X', 'PT A / KK Y', 1000000],
            ],
            [
                ['2026-03-01', '0250.SPK/DAN.01.03/PLNBATAM020300/2026', 'Pekerjaan Y', 'PT B / KK Z', 2000000],
                ['2026-03-02', '0200.SPK/DAN.01.03/PLNBATAM020300/2026', 'Duplikat lintas sheet', 'PT A / KK Y', 1000000],
            ],
        );

        $a = ImporSpk::analisis($file);

        $this->assertCount(2, $a['bernomor']); // 0200 & 0250
        $this->assertSame(1, $a['ditolak']);  // 0200 muncul lagi
    }

    public function test_tanpa_nomor_yang_sudah_ada_di_db_ditolak(): void
    {
        // Buat TANPA-SPK-1 di DB
        Spk::factory()->create(['nomor_spk' => 'TANPA-SPK-1', 'nama_pekerjaan' => 'Bahan Bakar', 'nilai_spk' => 500000]);

        $file = $this->buatFile([
            ['TANPA SPK', null, 'Bahan Bakar', null, 500000], // duplikat vs DB
            ['TANPA SPK', null, 'Belanja Material', null, 300000], // baru
        ]);

        $a = ImporSpk::analisis($file);

        $this->assertCount(0, $a['bernomor']);
        $this->assertCount(1, $a['tanpa_nomor']); // hanya Belanja Material
        $this->assertSame(1, $a['ditolak']);      // Bahan Bakar duplikat
    }
}
