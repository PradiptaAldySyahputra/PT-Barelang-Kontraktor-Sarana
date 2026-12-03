<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spk;

use App\Enums\DikerjakanOleh;
use App\Enums\StatusAntar;
use App\Enums\StatusSpk;
use App\Enums\StatusTagihan;
use App\Models\Mitra;
use App\Models\Spk;
use App\Observers\SinkronStatusTagihanObserver;
use App\Services\PenyimpanBerkas;
use App\Support\Format;
use App\Support\ImporSpk;
use App\Support\NotifikasiOperasional;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * SPK: daftar, formulir, detail, dan dua form status terpisah.
 *
 * Aturan yang dipegang (sama dengan Filament sebelumnya):
 *   - Hanya Admin yang boleh menambah/mengubah (Rules.md §4).
 *   - Status PEKERJAAN dan status TAGIHAN TIDAK diubah dari form utama -
 *     masing-masing punya form sendiri supaya tidak salah ubah data lain.
 *   - `Dibayar` hanya boleh kalau piutang sudah 0 (temuan audit A1).
 *   - SPK baru otomatis Draft + Belum Ditagihkan.
 *   - Dokumen (banyak berkas) disimpan di disk privat `nota`, kolom JSON `dokumen`.
 */
final class SpkController
{
    /** Batas atas nominal untuk menahan salah ketik — sama dengan Filament. */
    private const BATAS_NOMINAL = 10_000_000_000;

    private const MAKS_DOKUMEN = 10;

    /**
     * Form impor SPK dari file Excel.
     */
    public function imporForm(): View
    {
        $this->pastikanBolehInput();

        return view('spk.impor', [
            'judul' => 'Impor SPK dari File',
            'keterangan' => 'Unggah .xlsx berkolom Tanggal SPK, No SPK, Nama Pekerjaan, Lokasi, Nilai',
            'pratinjau' => session('impor_pratinjau'),
        ]);
    }

    /**
     * Langkah 1 — baca & analisis file, tampilkan pratinjau.
     */
    public function imporAnalisis(Request $request): RedirectResponse
    {
        $this->pastikanBolehInput();

        $validated = $request->validate([
            'berkas' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
        ]);

        $path = $validated['berkas']->getRealPath();

        try {
            $analisis = ImporSpk::analisis($path);
        } catch (\Throwable $e) {
            throw ValidationException::withMessages([
                'berkas' => 'Berkas tidak dapat dibaca: '.$e->getMessage(),
            ]);
        }

        // Alert ringkasan: bedakan "siap dimasukkan" vs "semua ditolak".
        $siap = count($analisis['bernomor']) + count($analisis['tanpa_nomor']);
        if ($siap > 0) {
            $pesan = "Terbaca {$siap} SPK siap dimasukkan "
                .'('.count($analisis['bernomor']).' bernomor, '.count($analisis['tanpa_nomor']).' tanpa nomor); '
                .$analisis['ditolak'].' ditolak (duplikat / tidak valid).';
            $jenis = 'info';
        } else {
            $pesan = 'Tidak ada SPK baru yang bisa dimasukkan. '
                .'Semua '.$analisis['ditolak'].' baris terbaca adalah duplikat atau tidak valid.';
            $jenis = 'peringatan';
        }

        return redirect()->route('panel.spk.impor')
            ->with('impor_pratinjau', $analisis)
            ->with('impor_alert', [
                'jenis' => $jenis,
                'pesan' => $pesan,
            ]);
    }

    /**
     * Langkah 2 — konfirmasi hasil pratinjau & simpan ke DB.
     */
    public function imporSimpan(Request $request): RedirectResponse
    {
        $this->pastikanBolehInput();

        $analisis = session('impor_pratinjau');

        if (! is_array($analisis)) {
            return redirect()->route('panel.spk.impor');
        }

        $hasil = ImporSpk::simpan($analisis);

        session()->forget('impor_pratinjau');
        session()->forget('impor_alert');

        $total = $hasil['berhasil'] + $hasil['tanpa_nomor_masuk'];
        if ($total > 0) {
            $pesan = "Impor selesai: {$hasil['berhasil']} SPK bernomor ditambahkan, "
                ."{$hasil['tanpa_nomor_masuk']} tanpa nomor (TANPA-SPK) ditambahkan.";

            return redirect()->route('panel.spk.impor')->with('sukses', $pesan);
        }

        $pesan = 'Tidak ada SPK baru yang dimasukkan: '
            ."semua baris ({$hasil['ditolak']}) ditolak (duplikat / tidak valid).";

        return redirect()->route('panel.spk.impor')->with('impor_alert', [
            'jenis' => 'peringatan',
            'pesan' => $pesan,
        ]);
    }

    public function create(): View
    {
        $this->pastikanBolehInput();

        return view('spk.form', [
            'judul' => 'Tambah SPK',
            'keterangan' => 'SPK baru otomatis berstatus Draft & Belum Ditagihkan',
            'spk' => null,
            'kembali' => route('panel.spk.index'),
            'opsiStatusAntar' => StatusAntar::opsi(),
            'riwayatAntar' => old('pengantaran', []),
            'opsiDikerjakan' => DikerjakanOleh::opsi(),
            'daftarMitra' => $this->daftarMitra(),
            'daftarSubkon' => $this->daftarSubkon(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->pastikanBolehInput();

        $data = $this->validasi($request);
        $data['status_spk'] = StatusSpk::Draft->value;
        $data['status_tagihan'] = StatusTagihan::BelumDitagihkan->value;
        $data['dibuat_oleh'] = $request->user()?->id;
        $data['dokumen'] = $this->simpanDokumen($request, []);

        // Riwayat pengantaran -> status terkini diturunkan dari entri terakhir.
        [$riwayatAntar, $statusAntar, $tanggalAntar] = $this->susunPengantaran($request->input('pengantaran', []));
        $data['pengantaran'] = $riwayatAntar;
        $data['status_antar'] = $statusAntar;
        $data['tanggal_antar'] = $tanggalAntar;

        $spk = Spk::query()->create($data);
        NotifikasiOperasional::segarkan();

        return redirect()
            ->route('panel.spk.show', $spk)
            ->with('berhasil', 'SPK '.$spk->nomor_spk.' berhasil dibuat.');
    }

    public function show(Request $request, Spk $spk): View
    {
        $spk->load(['mitra:id,nama', 'subkon:id,nama', 'pembuat:id,nama']);

        $asal = $this->kodeAsal($request->string('asal')->toString());

        return view('spk.show', [
            'judul' => 'Detail SPK',
            'keterangan' => $spk->nomor_spk.' - '.$spk->nama_pekerjaan,
            'spk' => $spk,
            'kembali' => $this->tujuanKembali($asal, $spk),
            'uangMasuk' => $spk->uangMasuk()->orderByDesc('tanggal')->orderByDesc('id')->get(),
            'uangKeluar' => $spk->uangKeluar()->orderByDesc('tanggal')->orderByDesc('id')->get(),
            'bolehUbah' => $this->bolehInput(),
        ]);
    }

    public function edit(Request $request, Spk $spk): View
    {
        $this->pastikanBolehInput();

        $asal = $this->kodeAsal($request->string('asal')->toString());
        $kembali = $this->tujuanKembali($asal, $spk);

        return view('spk.form', [
            'judul' => 'Ubah SPK',
            'keterangan' => $spk->nomor_spk,
            'spk' => $spk,
            'asal' => $asal,
            'kembali' => $kembali,
            'opsiStatusAntar' => StatusAntar::opsi(),
            'riwayatAntar' => old('pengantaran', $spk->pengantaran ?? []),
            'opsiDikerjakan' => DikerjakanOleh::opsi(),
            'daftarMitra' => $this->daftarMitra(),
            'daftarSubkon' => $this->daftarSubkon(),
        ]);
    }

    public function update(Request $request, Spk $spk): RedirectResponse
    {
        $this->pastikanBolehInput();

        $data = $this->validasi($request);

        /** @var list<string> $hapus */
        $hapus = array_values(array_filter((array) $request->input('hapus_dokumen', [])));
        $data['dokumen'] = $this->simpanDokumen($request, $spk->dokumen ?? [], $hapus);

        // Riwayat pengantaran -> status terkini diturunkan dari entri terakhir.
        [$riwayatAntar, $statusAntar, $tanggalAntar] = $this->susunPengantaran($request->input('pengantaran', []));
        $data['pengantaran'] = $riwayatAntar;
        $data['status_antar'] = $statusAntar;
        $data['tanggal_antar'] = $tanggalAntar;

        $nilaiLama = (float) $spk->nilai_spk;
        $tenggatLama = $spk->tanggal_akhir?->toDateString();
        $tenggatBaru = isset($data['tanggal_akhir']) && filled($data['tanggal_akhir'])
            ? Carbon::parse((string) $data['tanggal_akhir'])->toDateString()
            : null;

        if ($tenggatLama !== null && $tenggatBaru !== null && $tenggatBaru !== $tenggatLama) {
            $riwayat = $spk->perpanjangan ?? [];
            $riwayat[] = [
                'dari' => $tenggatLama,
                'ke' => $tenggatBaru,
                'alasan' => filled($data['keterangan'] ?? null) ? trim((string) $data['keterangan']) : 'Perubahan tenggat SPK',
                'dicatat' => now()->toDateString(),
            ];
            $data['perpanjangan'] = $riwayat;
        }

        $spk->update($data);
        NotifikasiOperasional::segarkan();

        // Jika nilai kontrak berubah, sinkronkan ulang status tagihan otomatis
        // terhadap pembayaran yang sudah masuk (misal nilai naik dari 10jt ke 20jt
        // ketika sudah dibayar 10jt -> status kembali ke Menunggu Pembayaran).
        if (abs($nilaiLama - (float) $spk->nilai_spk) > 0.01) {
            app(SinkronStatusTagihanObserver::class)->sinkron($spk->id);
        }

        $asal = $this->kodeAsal($request->string('asal')->toString());
        $tujuan = $asal !== '' ? $this->tujuanKembali($asal, $spk) : route('panel.spk.show', $spk);

        return redirect($tujuan)
            ->with('berhasil', 'Perubahan SPK tersimpan.');
    }

    public function destroy(Spk $spk): RedirectResponse
    {
        $this->pastikanBolehInput();

        $nomor = $spk->nomor_spk;

        // SPK yang sudah punya transaksi keuangan tidak dihapus - datanya
        // dipakai laporan piutang & arus kas.
        if ($spk->uangMasuk()->exists() || $spk->uangKeluar()->exists()) {
            return redirect()
                ->route('panel.spk.show', $spk)
                ->with('gagal', 'SPK '.$nomor.' sudah punya transaksi keuangan, jadi tidak bisa dihapus. Ubah statusnya menjadi Dibatalkan.');
        }

        $spk->delete();
        NotifikasiOperasional::segarkan();

        return redirect()
            ->route('panel.spk.index')
            ->with('berhasil', 'SPK '.$nomor.' dihapus.');
    }

    // ---------------------------------------------------------- status

    public function statusForm(Spk $spk): View
    {
        $this->pastikanBolehInput();

        $asalKode = $this->kodeAsal(request()->string('asal')->toString());

        // Jika datang dari dropdown ubah cepat (Terbit/Selesai), preselected
        // pilihan tersebut di form sehingga pengguna tinggal konfirmasi.
        $statusPilih = request()->string('status')->toString();
        if (! in_array($statusPilih, array_keys(StatusSpk::opsiCepat()), true)) {
            $statusPilih = $spk->status_spk?->value ?? 'draft';
        }

        return view('spk.status', [
            'judul' => 'Ubah Status Pekerjaan',
            'keterangan' => $spk->nomor_spk.' - '.$spk->nama_pekerjaan,
            'spk' => $spk,
            'opsiStatus' => StatusSpk::opsi(),
            'statusPilih' => $statusPilih,
            'asal' => $asalKode,
            'kembali' => $this->tujuanKembali($asalKode, $spk, route('panel.spk.monitoring', 'status')),
        ]);
    }

    public function statusUpdate(Request $request, Spk $spk): RedirectResponse
    {
        $this->pastikanBolehInput();

        $data = $request->validate([
            'status_spk' => ['required', Rule::in(array_keys(StatusSpk::opsi()))],
            'keterangan' => ['nullable', 'string', 'max:255', 'required_if:status_spk,'.StatusSpk::Dibatalkan->value],
        ], [
            'keterangan.required_if' => 'Alasan pembatalan wajib diisi ketika status SPK diubah menjadi Dibatalkan.',
        ]);

        $update = ['status_spk' => $data['status_spk']];
        if (filled($data['keterangan'] ?? null)) {
            $update['keterangan'] = trim((string) $data['keterangan']);
        }

        $spk->update($update);
        NotifikasiOperasional::segarkan();

        $asalKode = $this->kodeAsal($request->string('asal')->toString());

        return redirect($this->tujuanKembali($asalKode, $spk))
            ->with('berhasil', 'Status pekerjaan SPK '.$spk->nomor_spk.' diperbarui.');
    }

    public function billingForm(Spk $spk): View
    {
        $this->pastikanBolehInput();

        $asalKode = $this->kodeAsal(request()->string('asal')->toString());

        return view('spk.billing', [
            'judul' => 'Ubah Status Tagihan',
            'keterangan' => $spk->nomor_spk.' - '.$spk->nama_pekerjaan,
            'spk' => $spk,
            // Revisi Dokumen sudah menjadi status pekerjaan, jadi tidak lagi
            // ditawarkan di formulir tagihan. Nilai lama tetap lolos validasi.
            'opsiStatus' => StatusTagihan::opsiPenagihan(),
            'asal' => $asalKode,
            'kembali' => $this->tujuanKembali($asalKode, $spk, route('panel.spk.monitoring', 'billing')),
        ]);
    }

    public function billingUpdate(Request $request, Spk $spk): RedirectResponse
    {
        $this->pastikanBolehInput();

        $data = $request->validate([
            'status_tagihan' => ['required', Rule::in(array_keys(StatusTagihan::opsi()))],
        ]);

        $baru = $data['status_tagihan'];

        // `Dibayar` hanya boleh kalau faktanya memang lunas. Observer
        // pembayaran tidak bisa mencegah input manual ini (temuan audit A1).
        if ($baru === StatusTagihan::Dibayar->value) {
            $sisa = $spk->sisaTagih();

            if ((float) $spk->nilai_spk <= 0) {
                throw ValidationException::withMessages([
                    'status_tagihan' => 'Nilai SPK masih 0 (data belum lengkap) - status "Dibayar" belum bisa dipakai. Lengkapi nilai SPK dulu.',
                ]);
            }

            if ($sisa > 0.01) {
                throw ValidationException::withMessages([
                    'status_tagihan' => sprintf(
                        'Belum bisa "Dibayar": masih ada piutang %s dari nilai SPK %s (sudah diterima %s). Catat pembayarannya lebih dulu di menu Uang Masuk.',
                        Format::rupiah($sisa),
                        Format::rupiah((float) $spk->nilai_spk),
                        Format::rupiah($spk->totalPenerimaan()),
                    ),
                ]);
            }
        }

        $spk->update(['status_tagihan' => $baru]);
        NotifikasiOperasional::segarkan();

        $pesan = 'Status tagihan SPK '.$spk->nomor_spk.' disimpan.';

        if ($spk->fresh()?->status_tagihan === StatusTagihan::Dibayar) {
            $pesan .= ' SPK ini sekarang ada di menu "Tagihan Selesai SPK".';
        }

        $asalKode = $this->kodeAsal($request->string('asal')->toString());

        return redirect($this->tujuanKembali($asalKode, $spk))->with('berhasil', $pesan);
    }

    // ---------------------------------------------------------- bantu

    private function bolehInput(): bool
    {
        return (bool) auth()->user()?->bolehInput();
    }

    private function pastikanBolehInput(): void
    {
        abort_unless($this->bolehInput(), 403);
    }

    /**
     * Kembali ke menu ASAL (Detail / Status SPK / Tagihan SPK / Tagihan Selesai / List SPK).
     * Divalidasi dengan daftar putih (mencegah Open Redirect).
     */
    /**
     * Hanya kode asal yang dikenal yang diteruskan ke view/form; selain itu kosong.
     */
    private function kodeAsal(string $asal): string
    {
        return in_array($asal, ['show', 'list', 'status-spk', 'tagihan-spk', 'tagihan-selesai'], true) ? $asal : '';
    }

    private function tujuanKembali(string $asal, Spk $spk, ?string $default = null): string
    {
        return match ($asal) {
            'show' => route('panel.spk.show', $spk),
            'list' => route('panel.spk.index'),
            'status-spk' => route('panel.spk.monitoring', 'status'),
            'tagihan-spk' => route('panel.spk.monitoring', 'billing'),
            'tagihan-selesai' => route('panel.spk.monitoring', 'completed'),
            default => $default ?? route('panel.spk.index'),
        };
    }

    /**
     * @return array<string, string>
     */
    private function daftarMitra(): array
    {
        return Mitra::query()->pemberiKerja()->orderBy('nama')->pluck('nama', 'id')->all();
    }

    /**
     * @return array<string, string>
     */
    private function daftarSubkon(): array
    {
        return Mitra::query()->subkon()->orderBy('nama')->pluck('nama', 'id')->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function validasi(Request $request): array
    {
        // Normalisasi format rupiah pengguna (misal "250.000.000" atau "Rp 250.000.000")
        $request->merge([
            'nilai_spk' => Format::bersihkanUang($request->input('nilai_spk')),
        ]);

        $data = $request->validate([
            'nomor_spk' => ['required', 'string', 'max:150', Rule::unique('spk', 'nomor_spk')->ignore($request->route('spk'))],
            'tanggal_spk' => ['nullable', 'date'],
            'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_spk'],
            'nama_pekerjaan' => ['required', 'string', 'max:255'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'mitra_id' => ['nullable', 'integer', 'exists:mitra,id'],
            'nilai_spk' => ['required', 'numeric', 'min:0', 'max:'.self::BATAS_NOMINAL],
            'jenis_sumber' => ['nullable', Rule::in(['pln', 'luar', 'internal', 'lainnya'])],
            'sheet_lama' => ['nullable', 'string', 'max:100'],
            'status_antar' => ['nullable', Rule::in(array_keys(StatusAntar::opsi()))],
            'tanggal_antar' => ['nullable', 'date', 'before_or_equal:today'],
            'pengantaran' => ['nullable', 'array', 'max:20'],
            'pengantaran.*.tanggal' => ['nullable', 'date', 'before_or_equal:today'],
            'pengantaran.*.status' => ['nullable', Rule::in(array_keys(StatusAntar::opsi()))],
            'pengantaran.*.oleh' => ['nullable', 'string', 'max:100'],
            'pengantaran.*.tujuan' => ['nullable', 'string', 'max:100'],
            'pengantaran.*.catatan' => ['nullable', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'dikerjakan_oleh' => ['required', Rule::in(array_keys(DikerjakanOleh::opsi()))],
            'subkon_id' => ['nullable', 'integer', 'exists:mitra,id', 'required_if:dikerjakan_oleh,'.DikerjakanOleh::Subkon->value],
            'dokumen' => ['nullable', 'array', 'max:'.self::MAKS_DOKUMEN],
            'dokumen.*' => ['file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:'.PenyimpanBerkas::maksUkuranKb()],
        ]);

        $data['nomor_spk'] = trim((string) $data['nomor_spk']);
        $data['nama_pekerjaan'] = trim((string) $data['nama_pekerjaan']);
        $data['nilai_spk'] = (float) $data['nilai_spk'];

        /** @var Spk|null $spkLama */
        $spkLama = $request->route('spk');
        if ($spkLama instanceof Spk) {
            $sudahDiterima = (float) $spkLama->uangMasuk()->sum('jumlah');
            if ($sudahDiterima > 0 && $sudahDiterima > $data['nilai_spk'] + 0.01) {
                throw ValidationException::withMessages([
                    'nilai_spk' => sprintf(
                        'Nilai SPK tidak boleh lebih kecil dari total pembayaran yang sudah diterima (%s).',
                        Format::rupiah($sudahDiterima),
                    ),
                ]);
            }
        }

        if ($data['dikerjakan_oleh'] !== DikerjakanOleh::Subkon->value) {
            $data['subkon_id'] = null;
        }

        unset($data['dokumen']);

        return $data;
    }

    /**
     * Gabungkan dokumen lama (kecuali yang dihapus) dengan unggahan baru.
     *
     * @param  list<string>  $lama
     * @param  list<string>  $hapus
     * @return list<string>
     */
    /**
     * Susun riwayat pengantaran dari input repeater form, lalu turunkan status
     * terkini (`status_antar`) dan tanggal dari entri TERAKHIR.
     *
     * @param  list<array<string|int, mixed>>  $input
     * @return array{0: list<array<string, string|null>>, 1: string, 2: ?string}
     */
    private function susunPengantaran(array $input): array
    {
        $riwayat = [];
        foreach ($input as $entri) {
            if (! is_array($entri)) {
                continue;
            }
            $tanggal = isset($entri['tanggal']) && filled($entri['tanggal'])
                ? Carbon::parse((string) $entri['tanggal'])->toDateString()
                : null;
            $status = isset($entri['status']) && filled($entri['status'])
                ? (string) $entri['status']
                : StatusAntar::Belum->value;
            $oleh = isset($entri['oleh']) ? trim((string) $entri['oleh']) : '';
            $tujuan = isset($entri['tujuan']) ? trim((string) $entri['tujuan']) : '';
            $catatan = isset($entri['catatan']) ? trim((string) $entri['catatan']) : '';

            // Buang baris kosong (belum diisi sama sekali).
            if ($tanggal === null && $oleh === '' && $tujuan === '' && $catatan === '') {
                continue;
            }

            $riwayat[] = [
                'tanggal' => $tanggal,
                'status' => $status,
                'oleh' => $oleh !== '' ? $oleh : null,
                'tujuan' => $tujuan !== '' ? $tujuan : null,
                'catatan' => $catatan !== '' ? $catatan : null,
            ];
        }

        // Urut kronologis (jika tanggal tidak terisi, taruh di belakang).
        usort($riwayat, static fn (array $a, array $b): int => strcmp(
            (string) ($a['tanggal'] ?? ''),
            (string) ($b['tanggal'] ?? '')
        ));

        if ($riwayat === []) {
            return [[], StatusAntar::Belum->value, null];
        }

        $terakhir = $riwayat[array_key_last($riwayat)];
        $statusTerkini = (string) ($terakhir['status'] ?? StatusAntar::Belum->value);
        $tanggalTerkini = $terakhir['tanggal'];

        return [$riwayat, $statusTerkini, $tanggalTerkini];
    }

    private function simpanDokumen(Request $request, array $lama, array $hapus = []): array
    {
        $hasil = array_values(array_diff($lama, $hapus));

        /** @var list<UploadedFile> $berkas */
        $berkas = $request->file('dokumen', []) ?? [];

        foreach ($berkas as $file) {
            $path = app(PenyimpanBerkas::class)->simpanKe($file, 'spk', 'nota');

            if ($path !== null) {
                $hasil[] = $path;
            }
        }

        return array_slice($hasil, 0, self::MAKS_DOKUMEN);
    }
}
