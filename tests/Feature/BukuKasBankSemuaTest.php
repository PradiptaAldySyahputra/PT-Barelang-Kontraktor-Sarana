<?php

namespace Tests\Feature;

use App\Enums\AkunKas;
use App\Models\SaldoAwal;
use App\Models\UangKeluar;
use App\Support\BukuKasBank;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BukuKasBankSemuaTest extends TestCase
{
    use RefreshDatabase;

    public function test_periode_semua_memasukkan_saldo_awal(): void
    {
        SaldoAwal::updateOrCreate(['akun' => 'bank'], ['nominal' => 5_000_000]);
        UangKeluar::create([
            'akun' => 'bank',
            'kategori' => 'lainnya',
            'jumlah' => 1_000_000,
            'tanggal' => now()->subMonths(3)->toDateString(),
            'penerima' => 'Uji',
        ]);

        $buku = BukuKasBank::susun(AkunKas::Bank);

        $this->assertSame(5_000_000.0, $buku['saldo_awal']);
        $this->assertSame(4_000_000.0, $buku['saldo_akhir']);
    }
}
