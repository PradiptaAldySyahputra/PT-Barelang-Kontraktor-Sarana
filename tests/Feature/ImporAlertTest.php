<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Spk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ImporAlertTest extends TestCase
{
    use RefreshDatabase;

    private function buatFile(array $rows): UploadedFile
    {
        $ss = new Spreadsheet;
        $sheet = $ss->getActiveSheet();
        $sheet->fromArray([
            ['Tanggal', 'No SPK', 'Nama Pekerjaan', 'Lokasi', 'Nilai (Rp)'],
            ...$rows,
        ], null, 'A1');
        $tmp = tempnam(sys_get_temp_dir(), 'import').'.xlsx';
        (new Xlsx($ss))->save($tmp);

        return new UploadedFile($tmp, 'import.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    public function test_analisis_semua_ditolak_menampilkan_alert_peringatan(): void
    {
        // Buat SPK di DB, lalu impor ulang (semua duplikat bernomor).
        Spk::factory()->create(['nomor_spk' => 'X-1', 'nama_pekerjaan' => 'Pekerjaan X', 'nilai_spk' => 1000000]);

        $file = $this->buatFile([
            ['2026-01-01', 'X-1', 'Pekerjaan X', 'PT A', 'Rp 1,000,000'],
        ]);

        $this->actingAs(Pengguna::factory()->create())
            ->post('/panel/spk/impor', ['berkas' => $file])
            ->assertRedirect('/panel/spk/impor');

        $this->assertTrue(session()->has('impor_alert'));
        $this->assertSame('peringatan', session('impor_alert')['jenis']);
        $this->assertStringContainsString('duplikat', session('impor_alert')['pesan']);
    }

    public function test_simpan_semua_ditolak_alert_peringatan(): void
    {
        $pengguna = Pengguna::factory()->create();

        $analisis = [
            'bernomor' => [],
            'tanpa_nomor' => [],
            'ditolak' => 5,
        ];

        $this->actingAs($pengguna)
            ->withSession(['impor_pratinjau' => $analisis])
            ->post('/panel/spk/impor/simpan')
            ->assertRedirect('/panel/spk/impor');

        $this->assertFalse(session()->has('sukses'));
        $this->assertTrue(session()->has('impor_alert'));
        $this->assertSame('peringatan', session('impor_alert')['jenis']);
    }
}
