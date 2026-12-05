<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\AkunKas;
use App\Enums\KategoriPengeluaran;
use App\Models\UangKeluar;
use App\Models\UangMasuk;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * ARSIP NOTA (B2-7) - pencarian & pengunduhan nota per periode.
 *
 * ⚠️ KENAPA PERLU:
 * Nota tersimpan sebagai berkas lepas di disk. Untuk mencari "nota tanggal
 * sekian, bulan sekian" admin harus menelusuri folder manual (seperti
 * `D:\NOTA BKS\2026\8. AGUSTUS\1`). Halaman Arsip Nota menggantikannya:
 * filter tanggal/periode/akun/kategori → unduh langsung, atau unduh semua
 * sebagai ZIP.
 *
 * ⚠️ TIDAK ADA TABEL BARU: arsip dibangun dari relasi `bukti` (JSON) pada
 * uang_masuk & uang_keluar yang sudah ada. Tidak melanggar scope lock.
 *
 * ⚠️ SATU BARIS ARSIP = SATU BERKAS. Nama unduhan dibuat otomatis
 * `YYYY-MM-DD (n).ext` agar admin tidak menamai manual (1.1 / 1.2 dst).
 */
final class ArsipNota
{
    /**
     * Cari nota sesuai filter.
     *
     * @param  array{tanggal_awal?: string|null, tanggal_akhir?: string|null, akun?: string|null, kategori?: string|null, q?: string|null}  $filter
     * @return Collection<int, array{jenis: string, tanggal: Carbon, akun: string|null, kategori: string|null, penerima: string|null, keterangan: string|null, path: string, nama: string, ada: bool, url: string|null}>
     */
    public static function cari(array $filter = []): Collection
    {
        $hasil = collect();

        $awal = filled($filter['tanggal_awal'] ?? null) ? Carbon::parse($filter['tanggal_awal']) : null;
        $akhir = filled($filter['tanggal_akhir'] ?? null) ? Carbon::parse($filter['tanggal_akhir']) : null;
        $akun = $filter['akun'] ?? null;
        $kategori = $filter['kategori'] ?? null;
        $q = $filter['q'] ?? null;
        $jenis = $filter['jenis'] ?? null;
        $jenisSlug = match ($jenis) {
            'Uang Masuk' => 'masuk',
            'Uang Keluar' => 'keluar',
            default => $jenis,
        };

        // Uang keluar
        if ($jenisSlug !== 'masuk') {
            UangKeluar::query()
                ->with('spk:id,nomor_spk')
                ->when($awal, fn ($query) => $query->where('tanggal', '>=', $awal->toDateString()))
                ->when($akhir, fn ($query) => $query->where('tanggal', '<=', $akhir->toDateString()))
                ->when($akun, fn ($query) => $query->where('akun', $akun))
                ->when($kategori, fn ($query) => $query->where('kategori', $kategori))
                ->when($q, function ($query) use ($q): void {
                    $query->where(function ($sub) use ($q): void {
                        $sub->where('penerima', 'like', "%{$q}%")
                            ->orWhere('keterangan', 'like', "%{$q}%");
                    });
                })
                ->whereNotNull('bukti')
                ->orderByDesc('tanggal')
                ->get()
                ->each(function (UangKeluar $r) use ($hasil): void {
                    $daftarBukti = array_values(array_filter((array) ($r->bukti ?? [])));
                    // Jika memiliki potongan crop spesifik, prioritaskan potongan tersebut agar tidak duplikat dengan berkas master
                    $adaPotongan = collect($daftarBukti)->contains(fn ($p) => str_starts_with((string) $p, 'uang_keluar/potongan/'));
                    if ($adaPotongan) {
                        $daftarBukti = array_values(array_filter($daftarBukti, fn ($p) => str_starts_with((string) $p, 'uang_keluar/potongan/')));
                    }

                    foreach ($daftarBukti as $path) {
                        $hasil->push(self::baris(
                            'Uang Keluar',
                            $r->tanggal,
                            $r->akun instanceof AkunKas ? $r->akun->value : $r->akun,
                            $r->kategori instanceof KategoriPengeluaran ? $r->kategori->label() : $r->kategori,
                            $r->penerima,
                            $r->keterangan,
                            (string) $path,
                            $r->id,
                            route('panel.cash-out.edit', ['uangKeluar' => $r, 'asal' => 'receipts']),
                            $r->spk?->nomor_spk,
                            $r->jumlah,
                        ));
                    }
                });
        }

        // Uang masuk (hanya disertakan jika filter kategori pengeluaran tidak sedang aktif,
        // karena Uang Masuk tidak memiliki kategori pengeluaran)
        if (! filled($kategori) && $jenisSlug !== 'keluar') {
            UangMasuk::query()
                ->with(['spk:id,nomor_spk,mitra_id', 'spk.mitra:id,nama', 'mitra:id,nama'])
                ->when($awal, fn ($query) => $query->where('tanggal', '>=', $awal->toDateString()))
                ->when($akhir, fn ($query) => $query->where('tanggal', '<=', $akhir->toDateString()))
                ->when($akun, fn ($query) => $query->where('akun', $akun))
                ->when($q, function ($query) use ($q): void {
                    $query->where(function ($sub) use ($q): void {
                        $sub->where('keterangan', 'like', "%{$q}%")
                            ->orWhere('nomor_spk', 'like', "%{$q}%")
                            ->orWhereHas('mitra', fn ($m) => $m->where('nama', 'like', "%{$q}%"))
                            ->orWhereHas('spk.mitra', fn ($m) => $m->where('nama', 'like', "%{$q}%"));
                    });
                })
                ->whereNotNull('bukti')
                ->orderByDesc('tanggal')
                ->get()
                ->each(function (UangMasuk $r) use ($hasil): void {
                    $daftarBukti = array_values(array_filter((array) ($r->bukti ?? [])));
                    $adaPotongan = collect($daftarBukti)->contains(fn ($p) => str_starts_with((string) $p, 'uang_masuk/potongan/'));
                    if ($adaPotongan) {
                        $daftarBukti = array_values(array_filter($daftarBukti, fn ($p) => str_starts_with((string) $p, 'uang_masuk/potongan/')));
                    }

                    $namaMitra = $r->spk?->mitra?->nama ?? $r->mitra?->nama;

                    foreach ($daftarBukti as $path) {
                        $hasil->push(self::baris(
                            'Uang Masuk',
                            $r->tanggal,
                            $r->akun instanceof AkunKas ? $r->akun->value : $r->akun,
                            null,
                            $namaMitra,
                            $r->keterangan,
                            (string) $path,
                            $r->id,
                            route('panel.cash-in.edit', ['uangMasuk' => $r, 'asal' => 'receipts']),
                            $r->spk?->nomor_spk ?? $r->nomor_spk,
                            $r->jumlah,
                        ));
                    }
                });
        }

        return $hasil
            ->sortByDesc(fn (array $b): int => $b['tanggal']->getTimestamp())
            ->values()
            // Beri nomor urut per tanggal untuk nama unduhan otomatis.
            ->groupBy(fn (array $b): string => $b['tanggal']->format('Y-m-d'))
            ->flatMap(function (Collection $grup): Collection {
                $n = 1;

                return $grup->map(function (array $b) use (&$n): array {
                    $ext = strtolower(pathinfo($b['path'], PATHINFO_EXTENSION) ?: 'bin');
                    $b['nama'] = $b['tanggal']->format('Y-m-d').' ('.$n.').'.$ext;
                    $n++;

                    return $b;
                });
            })
            ->values();
    }

    /**
     * @return array{jenis: string, tanggal: Carbon, akun: string|null, kategori: string|null, penerima: string|null, keterangan: string|null, path: string, nama: string, ada: bool, url: string|null}
     */
    private static function baris(
        string $jenis,
        Carbon $tanggal,
        ?string $akun,
        ?string $kategori,
        ?string $penerima,
        ?string $keterangan,
        string $path,
        ?int $modelId = null,
        ?string $editUrl = null,
        ?string $spkNomor = null,
        ?string $jumlah = null,
    ): array {
        return [
            'jenis' => $jenis,
            'tanggal' => $tanggal,
            'akun' => $akun,
            'kategori' => $kategori,
            'penerima' => $penerima,
            'keterangan' => $keterangan,
            'path' => $path,
            'nama' => '', // diisi setelah pengelompokan
            'ada' => Nota::ada($path),
            'url' => Nota::url($path),
            'model_id' => $modelId,
            'edit_url' => $editUrl,
            'spk_nomor' => $spkNomor,
            'jumlah' => $jumlah,
            // Thumbnail (B2-7): hanya gambar yang bisa dipratinjau langsung;
            // PDF ditandai supaya view menampilkan ikon, bukan <img> rusak.
            'gambar' => self::gambar($path),
        ];
    }

    /**
     * Apakah berkas nota berupa gambar (bisa ditampilkan sebagai thumbnail)?
     */
    public static function gambar(string $path): bool
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp'], true);
    }

    /**
     * Hitung berkas & ukuran total arsip yang benar-benar ada di disk.
     *
     * Dipakai untuk menolak unduhan ZIP raksasa sebelum ZIP dibangun —
     * lebih murah daripada membuat 151 MB lalu membuangnya.
     *
     * @param  Collection<int, array<string, mixed>>  $arsip
     * @return array{berkas: int, byte: int}
     */
    public static function hitungUkuran(Collection $arsip): array
    {
        $disk = Storage::disk('nota');
        $berkas = 0;
        $byte = 0;

        foreach ($arsip as $b) {
            if (! ($b['ada'] ?? false)) {
                continue;
            }

            try {
                if ($disk->exists($b['path'])) {
                    $berkas++;
                    $byte += $disk->size($b['path']);
                }
            } catch (\Throwable) {
                // Berkas hilang di tengah jalan: lewati, jangan gagalkan hitungan.
            }
        }

        return ['berkas' => $berkas, 'byte' => $byte];
    }

    /**
     * Buat berkas ZIP dari daftar arsip (untuk "Unduh semua").
     *
     * ⚠️ KENAPA `addFile` (BUKAN `addFromString`) - perbaikan BUG-3:
     * Dulu seluruh isi berkas dimuat ke memori (`$disk->get()` +
     * `addFromString()`). ZIP puluhan nota PDF besar bisa menghabiskan memori
     * (OOM) dan membuat permintaan gagal. `addFile()` men-STERAM dari disk,
     * jadi memori tetap kecil walau berkasnya besar.
     *
     * @param  Collection<int, array<string, mixed>>  $arsip
     * @return string|null Path absolut berkas ZIP, atau null bila tidak ada berkas.
     */
    public static function buatZip(Collection $arsip): ?string
    {
        $ada = $arsip->where('ada', true);

        if ($ada->isEmpty()) {
            return null;
        }

        // tempnam() membuat berkas kosong TANPA ekstensi. Nama itu dipakai
        // sebagai dasar, lalu berkas kosongnya dihapus - kalau tidak, tiap
        // unduhan meninggalkan sampah /tmp/arsip-notaXXXX (0 byte).
        $dasar = tempnam(sys_get_temp_dir(), 'arsip-nota');

        if ($dasar === false) {
            return null;
        }

        $zipPath = $dasar.'.zip';
        @unlink($dasar);

        $zip = new \ZipArchive;

        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            // Bersihkan berkas kosong sisa tempnam() supaya tidak jadi sampah.
            @unlink($zipPath);

            return null;
        }

        $disk = Storage::disk('nota');
        $terisi = false;
        $tertutup = false;
        $pertahankan = false;

        try {
            foreach ($ada as $b) {
                // Simpan dalam sub-folder per tanggal agar rapi.
                $namaDalamZip = $b['tanggal']->format('Y-m-d').'/'.$b['nama'];

                try {
                    $absolut = $disk->path($b['path']);

                    if (! is_file($absolut)) {
                        continue;
                    }

                    // addFile() men-stream dari disk - tidak memuat isi ke memori.
                    $zip->addFile($absolut, $namaDalamZip);
                    $terisi = true;
                } catch (\Throwable $e) {
                    // Berkas bisa terhapus di tengah jalan - lewati, jangan gagalkan
                    // seluruh ZIP hanya karena satu berkas hilang.
                    report($e);
                }
            }

            $zip->close();
            $tertutup = true;

            // Tidak ada berkas yang benar-benar masuk → jangan kirim ZIP kosong.
            if (! $terisi) {
                return null;
            }

            $pertahankan = true;

            return $zipPath;
        } finally {
            // Pastikan berkas ZIP sementara selalu dibersihkan walau ada exception
            // di tengah loop/penutupan (kalau tidak, sampah /tmp menumpuk).
            if (! $pertahankan) {
                if (! $tertutup) {
                    try {
                        $zip->close();
                    } catch (\Throwable) {
                        // abaikan — kita tetap hapus berkasnya
                    }
                }

                @unlink($zipPath);
            }
        }
    }
}
