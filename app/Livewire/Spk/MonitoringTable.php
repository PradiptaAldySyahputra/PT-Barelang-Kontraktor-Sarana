<?php

declare(strict_types=1);

namespace App\Livewire\Spk;

use App\Enums\StatusAntar;
use App\Enums\StatusSpk;
use App\Enums\StatusTagihan;
use App\Models\Spk;
use App\Support\NotifikasiOperasional;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Tiga menu monitoring SPK dalam SATU komponen — bedanya hanya penyaring:
 *
 *   status    → Status SPK          : semua SPK, urut tenggat terdekat
 *   billing   → Tagihan SPK         : status tagihan != Dibayar
 *   completed → Tagihan Selesai SPK : status tagihan = Dibayar
 *
 * Satu komponen, tiga mode: perilaku tabel (cari, urut, paginasi) identik,
 * jadi menyalinnya tiga kali hanya menambah tempat bug.
 */
final class MonitoringTable extends Component
{
    /**
     * @var list<string>
     */
    private const URUT_SAH = ['tanggal_akhir', 'tanggal_spk', 'nomor_spk', 'nilai_spk'];

    private const MODE_SAH = ['status', 'billing', 'completed'];

    private const PER_HALAMAN = 50;

    public string $mode = 'status';

    #[Url(as: 'q', except: '')]
    public string $cari = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $tagihan = '';

    #[Url(as: 'antar', except: '')]
    public string $antar = '';

    #[Url(as: 'tanggal', except: '')]
    public string $tanggal = '';

    #[Url(as: 'periode', except: '')]
    public string $periode = '';

    #[Url(as: 'semua', except: false)]
    public bool $semua = false;

    #[Url(except: 'tanggal_akhir')]
    public string $urut = 'tanggal_akhir';

    #[Url(except: 'asc')]
    public string $arah = 'asc';

    public function mount(string $mode = 'status'): void
    {
        $this->mode = in_array($mode, self::MODE_SAH, true) ? $mode : 'status';
    }

    public function updating(string $properti): void
    {
        if (in_array($properti, ['cari', 'status', 'tagihan', 'antar', 'periode'], true)) {
            $this->semua = false;
        }
    }

    public function urutkan(string $kolom): void
    {
        if (! in_array($kolom, self::URUT_SAH, true)) {
            return;
        }

        if ($this->urut === $kolom) {
            $this->arah = $this->arah === 'asc' ? 'desc' : 'asc';

            return;
        }

        $this->urut = $kolom;
        $this->arah = 'asc';
    }

    public function bersihkan(): void
    {
        $this->reset('cari', 'status', 'tagihan', 'antar', 'tanggal', 'periode', 'semua');
    }

    /**
     * Dropdown ubah cepat: hanya status aman (Terbit/Selesai) yang disimpan
     * langsung dari baris tabel. Status lain (termasuk Dibatalkan) tetap
     * dikelola lewat halaman Ubah Status.
     */
    public function ubahStatusCepat(int $spkId, string $status): void
    {
        if (! (bool) auth()->user()?->bolehInput()) {
            return;
        }

        if (! in_array($status, array_keys(StatusSpk::opsiCepat()), true)) {
            return;
        }

        $spk = Spk::query()->find($spkId);

        if ($spk === null) {
            return;
        }

        // Pekerjaan yang sudah lunas tidak boleh diubah status cepat lewat
        // tabel (hindari mengubah status SPK yang tagihannya sudah Dibayar).
        if ($spk->status_tagihan === StatusTagihan::Dibayar) {
            return;
        }

        $spk->update(['status_spk' => $status]);
        NotifikasiOperasional::segarkan();
    }

    /**
     * Dropdown ubah cepat tagihan: hanya status penagihan yang aman yang
     * disimpan langsung dari baris tabel. "Dibayar" hanya boleh kalau
     * faktanya lunas (sisa piutang 0) — sinkron dengan validasi form billing.
     */
    public function ubahTagihanCepat(int $spkId, string $tagihan): void
    {
        if (! (bool) auth()->user()?->bolehInput()) {
            return;
        }

        if (! in_array($tagihan, array_keys(StatusTagihan::opsiPenagihan()), true)) {
            return;
        }

        $spk = Spk::query()->find($spkId);

        if ($spk === null) {
            return;
        }

        if ($tagihan === StatusTagihan::Dibayar->value) {
            if ((float) $spk->nilai_spk <= 0) {
                return;
            }

            if ($spk->sisaTagih() > 0.01) {
                return;
            }
        }

        $spk->update(['status_tagihan' => $tagihan]);
        NotifikasiOperasional::segarkan();
    }

    public function render(): View
    {
        // `?urut=` datang dari URL → validasi ulang agar kolom asing tidak
        // masuk ke orderBy() dan memicu 500.
        if (! in_array($this->urut, self::URUT_SAH, true)) {
            $this->urut = 'tanggal_akhir';
        }

        $kueri = $this->kueri();

        return view('livewire.spk.monitoring-table', [
            'daftar' => (clone $kueri)
                ->with(['mitra:id,nama', 'subkon:id,nama'])
                ->withSum('uangMasuk as total_masuk', 'jumlah')
                ->orderBy($this->urut, $this->arah)
                ->when(! $this->semua, fn ($q) => $q->limit(self::PER_HALAMAN))
                ->get(),
            'ringkas' => [
                'jumlah' => (clone $kueri)->count(),
            ],
            'opsiStatus' => StatusSpk::opsiProgres(),
            'opsiStatusCepat' => StatusSpk::opsiCepat(),
            'opsiTagihan' => StatusTagihan::opsiPenagihan(),
            'opsiTagihanCepat' => StatusTagihan::opsiPenagihan(),
            'opsiStatusAntar' => StatusAntar::opsi(),
            'adaPenyaring' => trim($this->cari) !== '' || $this->status !== '' || $this->tagihan !== ''
                || $this->antar !== '' || $this->tanggal !== '' || $this->periode !== '',
            'bolehUbah' => (bool) auth()->user()?->bolehInput(),
            'daftarTenggat' => Spk::query()
                ->whereNotNull('tanggal_akhir')
                ->where('status_spk', '!=', StatusSpk::Dibatalkan->value)
                ->where(fn ($q) => $q->where('status_spk', '!=', StatusSpk::Selesai->value)->orWhereNull('status_spk'))
                ->orderBy('tanggal_akhir', 'asc')
                ->limit(6)
                ->get(['id', 'nomor_spk', 'nama_pekerjaan', 'tanggal_akhir', 'status_spk']),
            'asal' => $this->asalKode(),
        ]);
    }

    /** Tanggal awal dari preset periode ('' = tanpa batas, semua data). */
    private function awalPeriode(): ?string
    {
        return match ($this->periode) {
            'hari-ini' => now()->format('Y-m-d'),
            '7-hari' => now()->subDays(6)->format('Y-m-d'),
            'bulan' => now()->startOfMonth()->format('Y-m-d'),
            'tahun' => now()->startOfYear()->format('Y-m-d'),
            default => null,
        };
    }

    /**
     * Kode asal untuk breadcrumb kembali dari halaman Ubah Status.
     */
    private function asalKode(): string
    {
        return match ($this->mode) {
            'billing' => 'tagihan-spk',
            'completed' => 'tagihan-selesai',
            default => 'status-spk',
        };
    }

    /**
     * @return Builder<Spk>
     */
    private function kueri(): Builder
    {
        return Spk::query()
            ->when($this->mode === 'billing', function (Builder $q): void {
                // Tagihan aktif: hanya SPK yang BELUM lunas (status_tagihan != Dibayar).
                // Yang sudah lunas otomatis tampil di tab Tagihan Selesai.
                $q->where(function (Builder $w): void {
                    $w->where('status_tagihan', '!=', StatusTagihan::Dibayar->value)
                        ->orWhereNull('status_tagihan');
                });
            })
            ->when($this->mode === 'completed', function (Builder $q): void {
                // Tagihan Selesai: semua SPK yang sudah LUNAS (Dibayar),
                // apa pun status pekerjaannya — langsung pindah ke sini.
                $q->where('status_tagihan', StatusTagihan::Dibayar->value);
            })
            ->when($this->mode === 'status', function (Builder $q): void {
                // Status pekerjaan: tampilkan semua KECUALI yang sudah lunas
                // (lunas sudah pindah ke Tagihan Selesai).
                $q->where(function (Builder $w): void {
                    $w->where('status_tagihan', '!=', StatusTagihan::Dibayar->value)
                        ->orWhereNull('status_tagihan');
                });
            })
            ->when(trim($this->cari) !== '', function (Builder $q): void {
                $kata = '%'.trim($this->cari).'%';

                $q->where(function (Builder $w) use ($kata): void {
                    $w->where('nomor_spk', 'like', $kata)
                        ->orWhere('nama_pekerjaan', 'like', $kata)
                        ->orWhere('lokasi', 'like', $kata)
                        ->orWhereHas('mitra', fn (Builder $m) => $m->where('nama', 'like', $kata))
                        ->orWhereHas('subkon', fn (Builder $s) => $s->where('nama', 'like', $kata));
                });
            })
            ->when($this->tanggal !== '', fn (Builder $q) => $q->whereDate('tanggal_spk', $this->tanggal))
            ->when($this->awalPeriode() !== null, fn (Builder $q) => $q->whereDate('tanggal_spk', '>=', $this->awalPeriode()))
            ->when($this->status !== '' && $this->mode === 'status', fn (Builder $q) => $q->where('status_spk', $this->status))
            ->when($this->tagihan !== '' && $this->mode !== 'status', fn (Builder $q) => $q->where('status_tagihan', $this->tagihan))
            ->when($this->antar !== '', fn (Builder $q) => $q->where('status_antar', $this->antar));
    }
}
