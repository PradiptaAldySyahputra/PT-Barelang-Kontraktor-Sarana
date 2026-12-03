<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\SaldoAwal;
use App\Models\UangKeluar;
use App\Models\UangMasuk;
use App\Support\SaldoKas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * SALDO AWAL / PENYESUAIAN KAS & BANK.
 *
 * Nominal dasar per akun ditambahkan ke saldo berjalan:
 * saldo = saldo awal + Σ masuk − Σ keluar.
 */
class SaldoAwalTest extends TestCase
{
    use RefreshDatabase;

    public function test_saldo_awal_ditambahkan_ke_saldo_kas(): void
    {
        SaldoAwal::create(['akun' => 'kas', 'nominal' => 5_000_000]);

        UangMasuk::factory()->create(['akun' => 'kas', 'jumlah' => 10_000_000]);
        UangKeluar::factory()->create(['akun' => 'kas', 'jumlah' => 4_000_000]);

        $this->assertSame(11_000_000.0, SaldoKas::saldo('kas'));
    }

    public function test_ringkasan_memperhitungkan_saldo_awal_kedua_akun(): void
    {
        SaldoAwal::create(['akun' => 'kas', 'nominal' => 2_000_000]);
        SaldoAwal::create(['akun' => 'bank', 'nominal' => 50_000_000]);

        UangMasuk::factory()->create(['akun' => 'kas', 'jumlah' => 1_000_000]);
        UangMasuk::factory()->create(['akun' => 'bank', 'jumlah' => 10_000_000]);
        UangKeluar::factory()->create(['akun' => 'bank', 'jumlah' => 5_000_000]);

        $r = SaldoKas::ringkasan();

        $this->assertSame(3_000_000.0, $r['kas']);
        $this->assertSame(55_000_000.0, $r['bank']);
        $this->assertSame(58_000_000.0, $r['total']);
    }

    public function test_saldo_awal_default_nol_bila_belum_diseting(): void
    {
        UangMasuk::factory()->create(['akun' => 'kas', 'jumlah' => 7_000_000]);

        $this->assertSame(7_000_000.0, SaldoKas::saldo('kas'));
    }

    public function test_saldo_awal_dengan_tanggal_acuan_mengabaikan_transaksi_terdahulu(): void
    {
        SaldoAwal::create(['akun' => 'kas', 'nominal' => 1_000_000, 'tanggal' => '2026-10-31']);

        // Sebelum/ sama dengan tanggal acuan → sudah termasuk saldo awal (diabaikan).
        UangMasuk::factory()->create(['akun' => 'kas', 'tanggal' => '2026-10-01', 'jumlah' => 5_000_000]);
        UangKeluar::factory()->create(['akun' => 'kas', 'tanggal' => '2026-10-31', 'jumlah' => 3_000_000]);

        // Setelah tanggal acuan → dihitung.
        UangKeluar::factory()->create(['akun' => 'kas', 'tanggal' => '2026-11-05', 'jumlah' => 2_000_000]);
        UangMasuk::factory()->create(['akun' => 'kas', 'tanggal' => '2026-11-10', 'jumlah' => 500_000]);

        $this->assertSame(-500_000.0, SaldoKas::saldo('kas'));
    }
}
