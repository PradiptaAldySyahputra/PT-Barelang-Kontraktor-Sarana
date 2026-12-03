<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AkunKas;
use App\Models\Export;
use App\Models\Spk;
use App\Support\BukuKasBank;
use App\Support\LaporanData;
use App\Support\TandaTangan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Service untuk memproses ekspor laporan keuangan (CSV, XLSX, PDF).
 *
 * Murni mandiri tanpa dependensi pada Filament.
 */
class LaporanEkspor
{
    public function ekspor(
        string $jenis,
        string $format = 'csv',
        int $periode = 12,
        ?Carbon $mulai = null,
        ?Carbon $selesai = null,
    ): BinaryFileResponse {
        [$judul, $header, $baris] = $this->siapkanDataEkspor($jenis, $periode, $mulai, $selesai);

        $namaFile = str($judul)->slug().'-'.now()->format('Y-m-d');
        $labelPeriode = ($mulai !== null || $selesai !== null)
            ? (($mulai?->format('d/m/Y') ?? 'Awal').' s.d. '.($selesai?->format('d/m/Y') ?? 'Sekarang'))
            : $this->labelPeriode($periode);

        $ekstensi = match ($format) {
            'pdf' => 'pdf',
            'xlsx' => 'xlsx',
            default => 'csv',
        };

        // Simpan berkas ke disk (agar riwayat ekspor bisa diunduh ulang),
        // lalu kembalikan respons unduhan dari berkas tersimpan.
        $path = $this->simpanBerkas($format, $judul, $header, $baris, $namaFile, $labelPeriode);

        self::catatRiwayatEkspor($jenis, basename($path), count($baris), $path);

        $mime = match ($ekstensi) {
            'pdf' => 'application/pdf',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            default => 'text/csv; charset=UTF-8',
        };

        return response()->download($path, basename($path), ['Content-Type' => $mime]);
    }

    /**
     * Tulis berkas ekspor ke disk local (filament_exports) — kompatibel dengan
     * rute unduh riwayat (ekspor.unduh) yang membaca via Storage::disk('local').
     *
     * @return string path absolut berkas tersimpan
     */
    private function simpanBerkas(
        string $format,
        string $judul,
        array $header,
        array $baris,
        string $namaFile,
        string $labelPeriode,
    ): string {
        $nama = $namaFile.'.'.match ($format) {
            'pdf' => 'pdf',
            'xlsx' => 'xlsx',
            default => 'csv',
        };
        $rel = 'filament_exports/'.$nama;
        $abs = Storage::disk('local')->path($rel);

        match ($format) {
            'pdf' => Pdf::loadView('reports.pdf', [
                'judul' => $judul,
                'header' => $header,
                'baris' => $baris,
                'periode' => $labelPeriode,
                'tandaTangan' => TandaTangan::untukPdf(),
            ])->setPaper('a4', 'landscape')->save($abs),
            'xlsx' => $this->tulisXlsx($abs, $judul, $header, $baris),
            default => $this->tulisCsv($abs, $judul, $header, $baris),
        };

        return $abs;
    }

    /**
     * @return array{0: string, 1: array<int, string>, 2: array<int, mixed>}
     */
    public function siapkanDataEkspor(
        string $jenis,
        int $periode,
        ?Carbon $mulai = null,
        ?Carbon $selesai = null,
    ): array {
        $data = LaporanData::lengkap($periode, $mulai, $selesai);
        $awal = $mulai ?? LaporanData::tanggalAwal($periode);
        $akhir = $selesai ?? now();
        $labelPeriode = ($mulai !== null || $selesai !== null)
            ? (($mulai?->format('d/m/Y') ?? 'Awal').' s.d. '.($selesai?->format('d/m/Y') ?? 'Sekarang'))
            : $this->labelPeriode($periode);

        return match ($jenis) {
            'buku-kas', 'buku-bank' => (function () use ($jenis, $awal, $akhir, $labelPeriode): array {
                $akun = $jenis === 'buku-bank' ? AkunKas::Bank : AkunKas::Kas;
                $buku = BukuKasBank::susun($akun, $awal, $akhir);
                [$header, $baris] = BukuKasBank::untukEkspor($buku);

                return [
                    'Buku '.$akun->label().' ('.$labelPeriode.')',
                    $header,
                    $baris,
                ];
            })(),
            'masuk' => [
                'Laporan Uang Masuk per Bulan',
                ['Bulan', 'Jumlah Transaksi', 'Total Masuk', 'Total Keluar', 'Selisih'],
                $data['perBulan']->map(fn (array $r): array => [
                    $r['label'],
                    $r['jumlah_masuk'],
                    $r['masuk'],
                    $r['keluar'],
                    $r['selisih'],
                ])->all(),
            ],
            'keluar' => [
                'Laporan Uang Keluar per Kategori',
                ['Kategori', 'Jumlah Transaksi', 'Total'],
                $data['perKategori']->map(fn (array $r): array => [
                    $r['label'],
                    $r['jumlah_transaksi'],
                    $r['total'],
                ])->all(),
            ],
            'tenggat' => [
                'Laporan Tenggat SPK',
                ['Nomor SPK', 'Pekerjaan', 'Mitra', 'Tenggat', 'Sisa Hari', 'Keterangan', 'Nilai SPK'],
                $data['spkLewatTenggat']
                    ->map(fn (Spk $s): array => [
                        $s->nomor_spk,
                        $s->nama_pekerjaan,
                        $s->mitra?->nama ?? '-',
                        $s->tanggal_akhir?->format('d/m/Y') ?? '-',
                        $s->sisaTenggatHari() ?? '-',
                        'LEWAT TENGGAT',
                        (float) $s->nilai_spk,
                    ])
                    ->concat(
                        $data['spkMendekatiTenggat']->map(fn (Spk $s): array => [
                            $s->nomor_spk,
                            $s->nama_pekerjaan,
                            $s->mitra?->nama ?? '-',
                            $s->tanggal_akhir?->format('d/m/Y') ?? '-',
                            $s->sisaTenggatHari() ?? '-',
                            'MENDEKATI TENGGAT',
                            (float) $s->nilai_spk,
                        ])
                    )
                    ->all(),
            ],
            'piutang' => [
                'Laporan Piutang (SPK Belum Diterima Penuh)',
                ['Nomor SPK', 'Pekerjaan', 'Mitra', 'Nilai SPK', 'Sudah Diterima', 'Belum Diterima', 'Status Tagihan', 'Tenggat'],
                $data['daftarPiutang']->map(fn (Spk $s): array => [
                    $s->nomor_spk,
                    $s->nama_pekerjaan,
                    $s->mitra?->nama ?? '-',
                    (float) $s->nilai_spk,
                    $s->totalPenerimaan(),
                    $s->sisaTagih(),
                    $s->status_tagihan?->label() ?? 'Belum Ditagihkan',
                    $s->tanggal_akhir?->format('d/m/Y') ?? '-',
                ])->all(),
            ],
            default => [
                'Laporan Daftar SPK',
                ['Nomor SPK', 'Pekerjaan', 'Mitra', 'Tanggal', 'Nilai SPK', 'Sudah Diterima', 'Belum Diterima', 'Status SPK', 'Status Tagihan'],
                $data['daftarSpk']->map(fn (array $r): array => [
                    $r['nomor_asal'] ?? $r['nomor_spk'],
                    $r['pekerjaan'],
                    $r['mitra'] ?? '-',
                    $r['tanggal'] ?? 'TANPA SPK',
                    $r['nilai_spk'],
                    $r['diterima'],
                    $r['belum_diterima'],
                    $r['status_spk'],
                    $r['status_tagihan'],
                ])->all(),
            ],
        };
    }

    private function tulisCsv(string $path, string $judul, array $header, array $baris): void
    {
        $out = fopen($path, 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, [self::amanCsv($judul)], ';');
        fputcsv($out, ['Dicetak: '.now()->format('d/m/Y H:i')], ';');
        fputcsv($out, [], ';');
        fputcsv($out, array_map(self::amanCsv(...), $header), ';');

        foreach ($baris as $r) {
            fputcsv($out, array_map(self::amanCsv(...), (array) $r), ';');
        }

        fclose($out);
    }

    /**
     * Satu-satunya tempat penulisan XLSX: KOP, header beku & tebal, baris TOTAL, kolom tanda tangan.
     *
     * ponytail: OpenSpout v5 membuat Style/Row immutable (`with*`, `fromValuesWithStyle`).
     * Sebelumnya blok ini terduplikasi di unduhXlsx() dan simpanBerkasXlsx().
     */
    private function tulisXlsx(string $path, string $judul, array $header, array $baris): void
    {
        $writer = new XlsxWriter;
        $writer->openToFile($path);

        $writer->getCurrentSheet()->setSheetView((new SheetView)->withFreezeRow(7));

        $kopStyle = (new Style)->withFontBold(true)->withFontSize(14);
        $subKopStyle = (new Style)->withFontItalic(true)->withFontSize(10);
        $judulStyle = (new Style)->withFontBold(true)->withFontSize(12);
        $tebalStyle = (new Style)->withFontBold(true);

        $writer->addRow(Row::fromValuesWithStyle(['PT. BARELANG KONTRAKTOR SARANA'], $kopStyle));
        $writer->addRow(Row::fromValuesWithStyle(['Jasa Konstruksi & Ketenagalistrikan · Pulau Batam'], $subKopStyle));
        $writer->addRow(Row::fromValuesWithStyle([$judul], $judulStyle));
        $writer->addRow(Row::fromValues(['Dicetak: '.now()->translatedFormat('d F Y H:i').' WIB · Sistem Kontrol Keuangan']));
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValuesWithStyle($header, $tebalStyle));

        foreach ($baris as $r) {
            $writer->addRow(Row::fromValues(array_map(self::amanCsv(...), array_values((array) $r))));
        }

        // Buku Kas/Bank sudah menyisipkan baris TOTAL manual di akhir — jangan
        // auto-total ulang bila ada baris berlabel "TOTAL" (hindari ganda).
        $sudahAdaTotal = collect($baris)->contains(
            fn (mixed $r): bool => in_array('TOTAL', array_values((array) $r), true)
        );
        $total = $sudahAdaTotal ? null : self::hitungBarisTotal($header, $baris);

        if ($total !== null) {
            $writer->addRow(Row::fromValues([]));
            $writer->addRow(Row::fromValuesWithStyle($total, $tebalStyle));
        }

        // Tanda Tangan Resmi Format Perusahaan
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValuesWithStyle(['Mengetahui,', '', '', '', 'Dibuat Oleh,'], $tebalStyle));
        $writer->addRow(Row::fromValues(['Direktur Utama', '', '', '', 'Admin Keuangan']));
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValues(['( .................................... )', '', '', '', '( .................................... )']));

        $writer->close();
    }

    private static function amanCsv(mixed $nilai): mixed
    {
        if ($nilai === null || is_int($nilai) || is_float($nilai)) {
            return $nilai;
        }

        $teks = (string) $nilai;

        if ($teks === '') {
            return '';
        }

        if (in_array($teks[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$teks;
        }

        return $teks;
    }

    private static function hitungBarisTotal(array $header, array $baris): ?array
    {
        if ($baris === []) {
            return null;
        }

        $kolom = count($header);
        $total = array_fill(0, $kolom, null);
        $adaAngka = false;

        for ($i = 0; $i < $kolom; $i++) {
            $semuaAngka = true;
            $jumlah = 0.0;
            $terisi = false;

            foreach ($baris as $r) {
                $nilai = array_values((array) $r)[$i] ?? null;

                if (is_int($nilai) || is_float($nilai)) {
                    $jumlah += (float) $nilai;
                    $terisi = true;

                    continue;
                }

                if ($nilai !== null && $nilai !== '' && $nilai !== '-') {
                    $semuaAngka = false;

                    break;
                }
            }

            if ($semuaAngka && $terisi) {
                $total[$i] = $jumlah;
                $adaAngka = true;
            }
        }

        if (! $adaAngka) {
            return null;
        }

        foreach ($total as $i => $nilai) {
            if ($nilai === null) {
                $total[$i] = 'TOTAL';

                break;
            }
        }

        return $total;
    }

    public function simpanBerkasXlsx(
        string $jenis,
        int $periode,
        string $tujuanPath,
        ?Carbon $mulai = null,
        ?Carbon $selesai = null,
    ): void {
        [$judul, $header, $baris] = $this->siapkanDataEkspor($jenis, $periode, $mulai, $selesai);

        $this->tulisXlsx($tujuanPath, $judul, $header, $baris);
    }

    public function bundelZip(
        int $periode = 12,
        ?Carbon $mulai = null,
        ?Carbon $selesai = null,
    ): BinaryFileResponse {
        $label = str($this->labelPeriode($periode))->slug();
        $zipNama = 'bundel-laporan-bks-'.$label.'-'.now()->format('Y-m-d').'.zip';
        $tempDir = storage_path('app/temp-bundel-'.uniqid());
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $berkas = [
            '01-Buku-Kas-Operasional.xlsx' => 'buku-kas',
            '02-Buku-Bank-Rekening-Perusahaan.xlsx' => 'buku-bank',
            '03-Laporan-Uang-Masuk-per-Bulan.xlsx' => 'masuk',
            '04-Laporan-Uang-Keluar-per-Kategori.xlsx' => 'keluar',
            '05-Laporan-Piutang-SPK.xlsx' => 'piutang',
            '06-Laporan-Tenggat-SPK.xlsx' => 'tenggat',
            '07-Daftar-Seluruh-SPK.xlsx' => 'spk',
        ];

        $filesToDelete = [];
        $zipPath = $tempDir.DIRECTORY_SEPARATOR.$zipNama;
        $zip = new \ZipArchive;
        $zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);

        foreach ($berkas as $filename => $jenis) {
            $filePath = $tempDir.DIRECTORY_SEPARATOR.$filename;
            $this->simpanBerkasXlsx($jenis, $periode, $filePath, $mulai, $selesai);
            $zip->addFile($filePath, $filename);
            $filesToDelete[] = $filePath;
        }

        $zip->close();

        foreach ($filesToDelete as $f) {
            @unlink($f);
        }

        self::catatRiwayatEkspor('bundel-zip', $zipNama, count($berkas));

        $response = response()->download($zipPath, $zipNama, [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);

        // Bersihkan berkas + direktori penampung setelah terkirim.
        // `unlink` dulu: bila respons tidak pernah dikirim (tes/permintaan batal),
        // deleteFileAfterSend() tidak jalan dan ZIP tertinggal -> rmdir gagal.
        register_shutdown_function(static function () use ($tempDir, $zipPath): void {
            @unlink($zipPath);
            @rmdir($tempDir);
        });

        return $response;
    }

    public function labelPeriode(int $periode): string
    {
        return match ($periode) {
            1 => 'Bulan Ini',
            3 => '3 Bulan Terakhir',
            12 => '1 Tahun Terakhir',
            default => 'Semua Data',
        };
    }

    /**
     * Catat jejak ekspor ke tabel infrastruktur `exports` bila pengguna sedang login.
     */
    private static function catatRiwayatEkspor(string $jenis, string $namaBerkas, int $jumlahBaris, string $path = ''): void
    {
        $userId = Auth::id();
        if (! $userId) {
            return;
        }

        try {
            Export::create([
                'user_id' => (int) $userId,
                'exporter' => 'laporan:'.$jenis,
                'file_disk' => 'local',
                'file_name' => $namaBerkas,
                'total_rows' => $jumlahBaris,
                'processed_rows' => $jumlahBaris,
                'successful_rows' => $jumlahBaris,
                'completed_at' => now(),
            ]);
        } catch (\Throwable) {
            // Jangan gagalkan unduhan berkas bila gagal mencatat riwayat.
        }
    }
}
