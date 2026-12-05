<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AkunKas;
use App\Enums\KategoriPengeluaran;
use App\Enums\Peran;
use App\Enums\StatusSpk;
use App\Livewire\Receipt\ReceiptUploadForm;
use App\Models\Pengguna;
use App\Models\Spk;
use App\Models\UangKeluar;
use App\Models\UangMasuk;
use App\Support\ArsipNota;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Pengujian fitur Unggah & Ekstraksi Nota Mandiri.
 */
class ReceiptUploadTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Pengguna
    {
        return Pengguna::factory()->create(['peran' => Peran::Admin]);
    }

    public function test_komponen_unggah_nota_dapat_dimount(): void
    {
        Livewire::actingAs($this->admin())
            ->test(ReceiptUploadForm::class)
            ->assertOk()
            ->assertSet('daftarNota', []);
    }

    public function test_admin_bisa_tambah_kartu_nota_manual_dan_simpan(): void
    {
        $admin = $this->admin();
        $spk = Spk::factory()->create();

        $komponen = Livewire::actingAs($admin)
            ->test(ReceiptUploadForm::class)
            ->call('tambahNotaManual')
            ->assertCount('daftarNota', 1);

        $komponen->set('daftarNota.0.tanggal', now()->toDateString());
        $komponen->set('daftarNota.0.nominal', 250000);
        $komponen->set('daftarNota.0.akun', AkunKas::Kas->value);
        $komponen->set('daftarNota.0.kategori', KategoriPengeluaran::Material->value);
        $komponen->set('daftarNota.0.penerima', 'Toko Bangunan Jaya');
        $komponen->set('daftarNota.0.keterangan', 'Beli semen 5 sak');
        $komponen->set('daftarNota.0.spk_id', $spk->id);

        $komponen->call('simpanSemua')
            ->assertHasNoErrors()
            ->assertRedirect('/panel/receipts');

        $this->assertDatabaseHas('uang_keluar', [
            'jumlah' => '250000.00',
            'kategori' => KategoriPengeluaran::Material->value,
            'penerima' => 'Toko Bangunan Jaya',
            'spk_id' => $spk->id,
        ]);
    }

    public function test_admin_bisa_lampirkan_berkas_bukti_pada_kartu_nota_manual(): void
    {
        Storage::fake('nota');

        $admin = $this->admin();
        $berkas = UploadedFile::fake()->image('bukti-nota.jpg');

        $komponen = Livewire::actingAs($admin)
            ->test(ReceiptUploadForm::class)
            ->call('tambahNotaManual')
            ->set('daftarNota.0.tanggal', now()->toDateString())
            ->set('daftarNota.0.nominal', 125000)
            ->set('daftarNota.0.akun', AkunKas::Kas->value)
            ->set('daftarNota.0.kategori', KategoriPengeluaran::Material->value)
            ->set('daftarNota.0.berkas', $berkas)
            ->call('catatNamaBerkas', 0)
            ->assertSet('daftarNota.0.berkas_nama', 'bukti-nota.jpg');

        $komponen->call('simpanSemua')
            ->assertHasNoErrors()
            ->assertRedirect('/panel/receipts');

        $trx = UangKeluar::query()->firstOrFail();
        $this->assertNotEmpty($trx->bukti, 'Bukti harus tersimpan sebagai lampiran transaksi.');
        $this->assertTrue(Storage::disk('nota')->exists($trx->bukti[0]));
    }

    public function test_admin_bisa_lampirkan_berkas_bukti_pada_kartu_nota_manual_uang_masuk(): void
    {
        Storage::fake('nota');

        $admin = $this->admin();
        $spk = Spk::factory()->create(['nilai_spk' => 50000000]);
        $berkas = UploadedFile::fake()->image('bukti-masuk.jpg');

        $komponen = Livewire::actingAs($admin)
            ->test(ReceiptUploadForm::class)
            ->set('jenisTransaksi', 'masuk')
            ->call('tambahNotaManual')
            ->set('daftarNota.0.tanggal', now()->toDateString())
            ->set('daftarNota.0.nominal', 15000000)
            ->set('daftarNota.0.akun', AkunKas::Bank->value)
            ->set('daftarNota.0.spk_id', $spk->id)
            ->set('daftarNota.0.keterangan', 'Penerimaan termin pembayaran')
            ->set('daftarNota.0.berkas', $berkas)
            ->call('catatNamaBerkas', 0)
            ->assertSet('daftarNota.0.berkas_nama', 'bukti-masuk.jpg');

        $komponen->call('simpanSemua')
            ->assertHasNoErrors()
            ->assertRedirect('/panel/receipts');

        $trx = UangMasuk::query()->firstOrFail();
        $this->assertNotEmpty($trx->bukti, 'Bukti harus tersimpan sebagai lampiran transaksi uang masuk.');
        $this->assertTrue(Storage::disk('nota')->exists($trx->bukti[0]));
    }

    public function test_arsip_nota_mencegah_duplikasi_saat_memiliki_potongan(): void
    {
        $admin = $this->admin();

        // Rekaman uang keluar dengan 2 berkas bukti: 1 file master scan tumpuk + 1 file crop spesifik
        UangKeluar::factory()->create([
            'bukti' => [
                'uang_keluar/2026/11/06/scan-master.pdf',
                'uang_keluar/potongan/hash123/nota_1.jpg',
            ],
            'keterangan' => 'Uji anti duplikat arsip',
        ]);

        $daftarArsip = ArsipNota::cari(['q' => 'Uji anti duplikat arsip']);
        // Harus hanya 1 item yang tampil di arsip (yaitu file potongan crop), bukan 2 baris duplikat
        $this->assertCount(1, $daftarArsip);
        $this->assertSame('uang_keluar/potongan/hash123/nota_1.jpg', $daftarArsip->first()['path']);
    }

    public function test_admin_bisa_unggah_nota_sebagai_uang_masuk(): void
    {
        $admin = $this->admin();
        $spk = Spk::factory()->create(['nilai_spk' => 50000000]);

        $komponen = Livewire::actingAs($admin)
            ->test(ReceiptUploadForm::class)
            ->set('jenisTransaksi', 'masuk')
            ->call('tambahNotaManual');

        $komponen->set('daftarNota.0.tanggal', now()->toDateString());
        $komponen->set('daftarNota.0.nominal', 15000000);
        $komponen->set('daftarNota.0.akun', AkunKas::Bank->value);
        $komponen->set('daftarNota.0.spk_id', $spk->id);
        $komponen->set('daftarNota.0.keterangan', 'Penerimaan termin pembayaran');

        $komponen->call('simpanSemua')
            ->assertHasNoErrors()
            ->assertRedirect('/panel/receipts');

        $this->assertDatabaseHas('uang_masuk', [
            'jumlah' => '15000000.00',
            'spk_id' => $spk->id,
            'keterangan' => 'Penerimaan termin pembayaran',
        ]);
    }

    public function test_validasi_nominal_dan_tanggal_nota_diperlukan(): void
    {
        $komponen = Livewire::actingAs($this->admin())
            ->test(ReceiptUploadForm::class)
            ->call('tambahNotaManual');

        $komponen->set('daftarNota.0.tanggal', now()->addDays(2)->toDateString()); // masa depan
        $komponen->set('daftarNota.0.nominal', -5000); // minus

        $komponen->call('simpanSemua')
            ->assertHasErrors([
                'daftarNota.0.tanggal',
                'daftarNota.0.nominal',
            ]);

        $this->assertSame(0, UangKeluar::query()->count());
    }

    public function test_klik_ganda_simpan_semua_tidak_membuat_duplikat(): void
    {
        $admin = $this->admin();
        $spk = Spk::factory()->create();

        $komponen = Livewire::actingAs($admin)
            ->test(ReceiptUploadForm::class)
            ->call('tambahNotaManual');

        $komponen->set('daftarNota.0.tanggal', now()->toDateString());
        $komponen->set('daftarNota.0.nominal', 350000);
        $komponen->set('daftarNota.0.akun', AkunKas::Kas->value);
        $komponen->set('daftarNota.0.kategori', KategoriPengeluaran::Material->value);
        $komponen->set('daftarNota.0.penerima', 'Toko Besi Batam');
        $komponen->set('daftarNota.0.spk_id', $spk->id);

        // Simulasi pemicu simpan dua kali berturut-turut (double-click submit)
        $komponen->call('simpanSemua');
        $komponen->call('simpanSemua');

        // Harus tetap tepat 1 rekaman yang tersimpan di database, bukan 2
        $this->assertSame(1, UangKeluar::where('penerima', 'Toko Besi Batam')->count());
    }

    public function test_kategori_lainnya_wajib_isi_keterangan_dan_spk_dibatalkan_ditolak(): void
    {
        $spkBatal = Spk::factory()->create(['status_spk' => StatusSpk::Dibatalkan]);

        $komponen = Livewire::actingAs($this->admin())
            ->test(ReceiptUploadForm::class)
            ->call('tambahNotaManual');

        $komponen->set('daftarNota.0.tanggal', now()->toDateString());
        $komponen->set('daftarNota.0.nominal', 100000);
        $komponen->set('daftarNota.0.kategori', KategoriPengeluaran::Lainnya->value);
        $komponen->set('daftarNota.0.keterangan', '');

        $komponen->call('simpanSemua')
            ->assertHasErrors(['daftarNota.0.keterangan']);

        $komponen->set('daftarNota.0.keterangan', 'Biaya parkir proyek');
        $komponen->set('daftarNota.0.spk_id', $spkBatal->id);

        $komponen->call('simpanSemua')
            ->assertHasErrors(['daftarNota.0.spk_id']);

        $this->assertSame(0, UangKeluar::query()->count());
    }

    public function test_master_berkas_hanya_tersimpan_sekali_saat_banyak_kartu_manual(): void
    {
        $admin = $this->admin();
        $spk = Spk::factory()->create();

        // Skenario: OCR gagal (worker mati di server) sehingga pengguna punya
        // berkas master + beberapa kartu manual yang TIDAK punya potongan sendiri.
        // Sebelum perbaikan, setiap kartu mewarisi master yang sama → arsip ganda.
        $masterPath = 'uang_keluar/2026/11/06/scan-master.pdf';
        Storage::disk('nota')->put($masterPath, 'master-fake');

        $komponen = Livewire::actingAs($admin)
            ->test(ReceiptUploadForm::class)
            ->set('berkasTersimpanPath', $masterPath);

        // 3 kartu manual, semuanya tanpa potongan/berkas sendiri.
        foreach ([0, 1, 2] as $i) {
            $komponen->call('tambahNotaManual');
            $komponen->set("daftarNota.{$i}.tanggal", now()->toDateString());
            $komponen->set("daftarNota.{$i}.nominal", 100000);
            $komponen->set("daftarNota.{$i}.akun", AkunKas::Kas->value);
            $komponen->set("daftarNota.{$i}.kategori", KategoriPengeluaran::Material->value);
            $komponen->set("daftarNota.{$i}.penerima", 'Toko Uji');
            $komponen->set("daftarNota.{$i}.spk_id", $spk->id);
        }

        $komponen->call('simpanSemua')
            ->assertHasNoErrors()
            ->assertRedirect('/panel/receipts');

        // Harus ada 3 transaksi, tetapi master hanya muncul di SATU bukti.
        $this->assertSame(3, UangKeluar::where('penerima', 'Toko Uji')->count());
        $banyakMaster = UangKeluar::where('penerima', 'Toko Uji')
            ->get()
            ->filter(fn ($r) => in_array($masterPath, (array) $r->bukti, true))
            ->count();
        $this->assertSame(1, $banyakMaster, 'Berangkat master tidak boleh tersimpan di lebih dari satu transaksi.');
    }

    public function test_berkas_bukti_tidak_teronggok_di_disk_saat_validasi_gagal(): void
    {
        Storage::fake('nota');

        $admin = $this->admin();
        $berkas = UploadedFile::fake()->image('bukti-gagal.jpg');

        $komponen = Livewire::actingAs($admin)
            ->test(ReceiptUploadForm::class)
            ->call('tambahNotaManual')
            // Tanggal masa depan → seharusnya ditolak validasi.
            ->set('daftarNota.0.tanggal', now()->addDays(2)->toDateString())
            ->set('daftarNota.0.nominal', 100000)
            ->set('daftarNota.0.akun', AkunKas::Kas->value)
            ->set('daftarNota.0.kategori', KategoriPengeluaran::Material->value)
            ->set('daftarNota.0.berkas', $berkas)
            ->call('catatNamaBerkas', 0);

        $komponen->call('simpanSemua')->assertHasErrors(['daftarNota.0.tanggal']);

        // Tidak ada transaksi yang tersimpan, jadi tidak boleh ada berkas yatim
        // yang tertinggal di disk (cleanup pada jalur error).
        $this->assertSame(0, UangKeluar::query()->count());
        $this->assertSame([], Storage::disk('nota')->allFiles(), 'Berkas tidak boleh tersimpan saat validasi gagal.');
    }

    public function test_simpan_ditolak_saat_jumlah_nota_melebihi_batas_config(): void
    {
        // Batas dibuat kecil khusus uji ini (O-4 / MASTER-PLAN).
        config(['filesystems.nota_maks_jumlah_nota' => 2]);

        $komponen = Livewire::actingAs($this->admin())
            ->test(ReceiptUploadForm::class)
            ->call('tambahNotaManual')
            ->call('tambahNotaManual')
            ->call('tambahNotaManual');

        $komponen->set('daftarNota.0.tanggal', now()->toDateString());
        $komponen->set('daftarNota.0.nominal', 10000);
        $komponen->set('daftarNota.0.akun', AkunKas::Kas->value);
        $komponen->set('daftarNota.0.kategori', KategoriPengeluaran::Material->value);

        $komponen->call('simpanSemua')
            ->assertHasErrors(['berkasNota']);

        $this->assertDatabaseCount('uang_keluar', 0);
    }
}
