{{--
  Detail / Preview SPK (FR-SPK-005): Pusat kontrol pekerjaan & finansial SPK
--}}
@use('App\Support\Format')
@use('App\Support\Nota')

@php
  $kelasKartu = 'overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs';
  $kelasLabel = 'text-theme-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400';
  $kelasNilai = 'mt-1 text-base font-bold text-gray-900 dark:text-white';
  $kelasIkon = 'flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300';
  $kelasJudul = 'text-lg font-semibold text-gray-800 dark:text-white/90';
  $kelasHeader = 'flex items-start gap-3 border-b border-gray-200 px-6 py-5 dark:border-gray-800';
  $kelasSubjudul = 'mt-1 text-sm text-gray-500 dark:text-gray-400';

  $kelasBadge = [
    'gray' => 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300',
    'info' => 'bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300',
    'primary' => 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300',
    'success' => 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500',
    'warning' => 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-500',
    'danger' => 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-500',
  ];
  $badge = static fn (?string $warna): string => $kelasBadge[$warna ?? 'gray'] ?? $kelasBadge['gray'];

  $sisa = $spk->sisaTagih();
  $diterima = $spk->totalPenerimaan();
  $totalKeluar = (float) $uangKeluar->sum('jumlah');
@endphp

<x-layouts.app :judul="$judul" :keterangan="$keterangan" :kembali="$kembali ?? route('panel.spk.index')">
  <div class="space-y-6">

    {{-- 1. Header Toolbar & Tindakan Cepat Navigasi --}}
    <div class="{{ $kelasKartu }}">
      <div class="flex flex-col gap-5 px-5 py-6 md:px-6 lg:flex-row lg:items-center lg:justify-between">
        <div class="min-w-0 flex-1">
          <div class="flex flex-col gap-3">
            <div>
              <span class="angka block min-w-0 break-words text-2xl font-bold leading-tight text-gray-900 dark:text-white">
                {{ $spk->nomorAsal() }}
              </span>
            </div>
            <div class="flex flex-wrap items-center gap-2">
              <span class="inline-flex shrink-0 whitespace-nowrap rounded-lg px-3 py-1 text-xs font-semibold {{ $badge($spk->status_spk?->warnaBadge()) }}">
                {{ $spk->status_spk?->label() ?? 'Draft' }}
              </span>
              <span class="inline-flex shrink-0 whitespace-nowrap rounded-lg px-3 py-1 text-xs font-semibold {{ $badge($spk->status_tagihan?->warnaBadge()) }}">
                {{ $spk->status_tagihan?->label() ?? 'Belum Ditagihkan' }}
              </span>
              <span class="inline-flex shrink-0 whitespace-nowrap rounded-lg px-3 py-1 text-xs font-semibold {{ $badge($spk->status_antar?->warnaBadge()) }}">
                {{ $spk->status_antar?->label() ?? 'Belum Diantar' }}
              </span>
            </div>
          </div>
          <p class="mt-3 text-sm text-gray-600 dark:text-gray-300">
            {{ $spk->nama_pekerjaan }}
          </p>
        </div>

        @if ($bolehUbah)
          <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('panel.spk.edit', ['spk' => $spk, 'asal' => 'show']) }}"
              class="inline-flex h-11 items-center justify-center gap-1.5 rounded-xl border border-gray-200 bg-white px-4 text-sm font-semibold text-gray-700 shadow-theme-xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
              <svg class="h-4 w-4 text-gray-500 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
              </svg>
              Ubah SPK
            </a>
            <form method="POST" action="{{ route('panel.spk.destroy', $spk) }}"
              onsubmit="return konfirmasiAksi(this, {{ Js::from('Hapus SPK '.$spk->nomor_spk.'? Data akan dipindahkan ke tempat sampah dan dapat dipulihkan kapan saja.') }});">
              @csrf
              @method('DELETE')
              <button type="submit"
                class="inline-flex h-11 items-center justify-center gap-1.5 rounded-xl border border-error-200 bg-white px-4 text-sm font-semibold text-error-600 transition hover:bg-error-50 dark:border-error-500/30 dark:bg-gray-800 dark:text-error-400 dark:hover:bg-error-500/10"
                title="Hapus SPK ini">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                </svg>
                Hapus
              </button>
            </form>
          </div>
        @endif
      </div>
    </div>

    {{-- 2. Ringkasan Finansial Utama (4 Kartu Stat TailAdmin) --}}
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
      <div class="{{ $kelasKartu }} p-5 flex flex-col">
        <span class="{{ $kelasLabel }}">Nilai Pagu SPK</span>
        <h4 class="{{ $kelasNilai }} angka text-emerald-700 dark:text-emerald-400">
          {{ Format::rupiah((float) $spk->nilai_spk) }}
        </h4>
        <span class="mt-1 block text-theme-xs text-gray-500 dark:text-gray-400">Total nilai kontrak</span>
      </div>

      <div class="{{ $kelasKartu }} p-5 flex flex-col">
        <span class="{{ $kelasLabel }}">Sudah Diterima</span>
        <h4 class="{{ $kelasNilai }} angka text-emerald-700 dark:text-emerald-400">
          {{ Format::rupiah($diterima) }}
        </h4>
        <span class="mt-1 block text-theme-xs text-gray-500 dark:text-gray-400">Penerimaan dari PLN/Mitra</span>
      </div>

      <div class="{{ $kelasKartu }} p-5 flex flex-col">
        <span class="{{ $kelasLabel }}">Sisa Piutang</span>
        <h4 class="{{ $kelasNilai }} angka {{ $sisa > 0.01 ? 'text-error-600 dark:text-error-400' : 'text-emerald-700 dark:text-emerald-400' }}">
          {{ Format::rupiah($sisa) }}
        </h4>
        <span class="mt-1 block text-theme-xs text-gray-500 dark:text-gray-400">Belum dibayarkan</span>
      </div>

      <div class="{{ $kelasKartu }} p-5 flex flex-col">
        <span class="{{ $kelasLabel }}">Pengeluaran Lapangan</span>
        <h4 class="{{ $kelasNilai }} angka text-error-600 dark:text-error-400">
          {{ Format::rupiah($totalKeluar) }}
        </h4>
        <span class="mt-1 block text-theme-xs text-gray-500 dark:text-gray-400">Biaya material & subkon</span>
      </div>
    </div>

    {{-- 4. Detail Data SPK & Informasi Administrasi --}}
    <div class="grid gap-6 lg:grid-cols-3 items-start">
      <section class="{{ $kelasKartu }} lg:col-span-2">
        <div class="{{ $kelasHeader }}">
          <span class="{{ $kelasIkon }}">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
            </svg>
          </span>
          <div>
            <h3 class="{{ $kelasJudul }}">Informasi Kontrak &amp; Lokasi</h3>
          </div>
        </div>

        <div class="p-5 sm:p-6">
          <dl class="divide-y divide-gray-100 dark:divide-gray-800">
            <div class="grid grid-cols-1 gap-x-6 gap-y-1 py-2.5 sm:grid-cols-[220px_1fr]">
              <dt class="{{ $kelasLabel }} pt-0.5">Pemberi Kerja / Mitra</dt>
              <dd class="text-sm font-semibold text-gray-900 dark:text-white">{{ $spk->mitra?->nama ?? '—' }}</dd>
            </div>
            <div class="grid grid-cols-1 gap-x-6 gap-y-1 py-2.5 sm:grid-cols-[220px_1fr]">
              <dt class="{{ $kelasLabel }} pt-0.5">Lokasi Pekerjaan</dt>
              <dd class="text-sm font-semibold text-gray-900 dark:text-white">{{ $spk->lokasi ?: '—' }}</dd>
            </div>
            <div class="grid grid-cols-1 gap-x-6 gap-y-1 py-2.5 sm:grid-cols-[220px_1fr]">
              <dt class="{{ $kelasLabel }} pt-0.5">Pelaksana Pekerjaan</dt>
              <dd class="flex flex-wrap items-center gap-2">
                <span class="{{ $badge($spk->dikerjakan_oleh?->warnaBadge()) }} inline-flex rounded-md px-2.5 py-0.5 text-xs font-semibold">
                  {{ $spk->dikerjakan_oleh?->label() ?? '—' }}
                </span>
                @if ($spk->subkon)
                  <span class="text-sm font-medium text-gray-600 dark:text-gray-300">
                    Subkon: {{ $spk->subkon->nama }}
                  </span>
                @endif
              </dd>
            </div>
          </dl>
        </div>
      </section>

      {{-- Dokumen & Jadwal Tenggat --}}
      <section class="{{ $kelasKartu }} flex flex-col justify-between">
        <div>
          <div class="{{ $kelasHeader }}">
            <span class="{{ $kelasIkon }}">
              <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
              </svg>
            </span>
            <div>
              <h3 class="{{ $kelasJudul }}">Jadwal &amp; Berkas</h3>
            </div>
          </div>

          <div class="p-5 sm:p-6">
            <dl class="space-y-3">
            <div class="flex items-center justify-between">
              <dt class="{{ $kelasLabel }}">Tanggal Mulai</dt>
              <dd class="text-theme-sm font-semibold text-gray-800 dark:text-white">
                {{ $spk->tanggal_spk?->format('d/m/Y') ?? '—' }}
              </dd>
            </div>
            <div class="flex items-center justify-between">
              <dt class="{{ $kelasLabel }}">Batas Waktu (Tenggat)</dt>
          @php
            $tglTenggat = $spk->tenggatEfektif();
            $sisaHari = $tglTenggat ? (int) $tglTenggat->floatDiffInDays(now(), false) : null;
            $belumSelesai = ! $spk->sudahSelesai();
            $warnaTenggat = match (true) {
              ($sisaHari !== null && $sisaHari < 0 && $belumSelesai) => 'text-error-600 dark:text-error-400',
              ($sisaHari !== null && $sisaHari <= 7 && $belumSelesai) => 'text-error-500 dark:text-error-400',
              ($sisaHari !== null && $sisaHari <= 14 && $belumSelesai) => 'text-warning-600 dark:text-warning-400',
              default => 'text-gray-800 dark:text-white',
            };
          @endphp
              <dd class="text-theme-sm font-bold {{ $warnaTenggat }}">
                {{ $spk->tenggatEfektif()?->format('d/m/Y') ?? '—' }}
              </dd>
            </div>
          </dl>

          @if ($spk->pernahDiperpanjang())
            <div class="mt-3 border-t border-gray-100 pt-2.5 dark:border-gray-800">
              <p class="{{ $kelasLabel }}">Riwayat Perpanjangan ({{ $spk->jumlahPerpanjangan() }}x)</p>
              <ul class="mt-2 space-y-1.5 text-theme-xs text-gray-600 dark:text-gray-300">
                @foreach ($spk->perpanjangan as $item)
                  <li class="flex flex-wrap items-center justify-between gap-1">
                    <span class="angka font-medium">
                      {{ ! empty($item['dari']) ? \Illuminate\Support\Carbon::parse($item['dari'])->format('d/m/Y') : '—' }}
                      &rarr;
                      {{ ! empty($item['ke']) ? \Illuminate\Support\Carbon::parse($item['ke'])->format('d/m/Y') : '—' }}
                    </span>
                    @if (! empty($item['alasan']))
                      <span class="text-gray-500 dark:text-gray-400">({{ $item['alasan'] }})</span>
                    @endif
                  </li>
                @endforeach
              </ul>
            </div>
          @endif

          @if ($spk->dokumen)
            <div class="mt-4 border-t border-gray-100 pt-3 dark:border-gray-800">
              <p class="{{ $kelasLabel }}">Dokumen SPK Tersimpan ({{ count($spk->dokumen) }})</p>
              <ul class="mt-2 space-y-2">
                @foreach ($spk->dokumen as $path)
                  <li>
                    <a href="{{ Nota::url($path) }}" target="_blank" rel="noopener"
                      class="inline-flex items-center gap-2 truncate text-theme-xs font-semibold text-brand-600 hover:underline dark:text-brand-400"
                      title="{{ basename($path) }}">
                      <svg class="h-4 w-4 shrink-0 text-gray-500 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13" />
                      </svg>
                      <span class="truncate">{{ basename($path) }}</span>
                    </a>
                  </li>
                @endforeach
              </ul>
            </div>
          @endif

          @if ($spk->pengantaran)
            <div class="mt-4 border-t border-gray-100 pt-3 dark:border-gray-800">
              <p class="{{ $kelasLabel }}">Pengantaran Dokumen ({{ count($spk->pengantaran) }})</p>
              <ul class="mt-2 space-y-3">
                @foreach ($spk->pengantaran as $antar)
                  @php $statusAntar = \App\Enums\StatusAntar::tryFrom((string) ($antar['status'] ?? '')) ?? \App\Enums\StatusAntar::Belum; @endphp
                  <li class="rounded-lg border border-gray-200 p-3 dark:border-gray-800">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                      <span class="angka text-theme-sm font-semibold text-gray-800 dark:text-white">
                        {{ ! empty($antar['tanggal']) ? \Illuminate\Support\Carbon::parse($antar['tanggal'])->format('d/m/Y') : '—' }}
                      </span>
                      <span class="inline-flex rounded px-2 py-0.5 text-theme-xs font-semibold {{ $badge($statusAntar->warnaBadge()) }}">
                        {{ $statusAntar->label() }}
                      </span>
                    </div>
                    <div class="mt-1.5 space-y-0.5 text-theme-xs text-gray-600 dark:text-gray-300">
                      @if (! empty($antar['oleh']))
                        <p>Dibawa oleh: <strong class="text-gray-800 dark:text-white">{{ $antar['oleh'] }}</strong></p>
                      @endif
                      @if (! empty($antar['tujuan']))
                        <p>Tujuan: <strong class="text-gray-800 dark:text-white">{{ $antar['tujuan'] }}</strong></p>
                      @endif
                      @if (! empty($antar['catatan']))
                        <p class="text-gray-500 dark:text-gray-400">{{ $antar['catatan'] }}</p>
                      @endif
                    </div>
                  </li>
                @endforeach
              </ul>
            </div>
          @endif
        </div>
        </div>
      </section>
    </div>

    {{-- 5. Dua Tabel Riwayat Keuangan: Uang Masuk & Uang Keluar --}}
    <div class="grid gap-6 lg:grid-cols-2">
      {{-- Uang Masuk --}}
      <section class="{{ $kelasKartu }} overflow-hidden">
        <div class="{{ $kelasHeader }}">
          <span class="{{ $kelasIkon }}">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
          </span>
          <div class="flex-1">
            <h3 class="{{ $kelasJudul }}">Riwayat Uang Masuk</h3>
            <p class="{{ $kelasSubjudul }}">
              {{ $uangMasuk->count() }} transaksi &middot; Total {{ Format::rupiah($diterima) }}
            </p>
          </div>
          @if ($bolehUbah)
            <a href="{{ route('panel.cash-in.create', ['spk_id' => $spk->id]) }}"
              class="inline-flex items-center gap-1.5 rounded-lg border border-success-200 bg-success-50 px-3 py-1.5 text-theme-sm font-semibold text-success-700 hover:bg-success-100 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-400 transition">
              + Uang Masuk
            </a>
          @endif
        </div>

        @if ($uangMasuk->isEmpty())
          <p class="px-5 py-8 text-center text-theme-sm text-gray-500 dark:text-gray-400">
            Belum ada uang masuk untuk SPK ini.
          </p>
        @else
          <div class="overflow-x-auto">
            <table class="w-full text-left text-theme-sm">
              <thead>
                <tr class="border-b border-gray-100 text-theme-xs uppercase text-gray-500 dark:border-gray-800 dark:text-gray-400 bg-gray-50/50 dark:bg-white/[0.01]">
                  <th class="px-4 py-2.5">Tanggal</th>
                  <th class="px-3 py-2.5">Akun</th>
                  <th class="px-3 py-2.5">Keterangan</th>
                  <th class="px-4 py-2.5 text-right">Jumlah</th>
                  <th class="w-20 px-3 py-2.5 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @foreach ($uangMasuk as $masuk)
                  <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                    <td class="px-4 py-2.5 whitespace-nowrap text-gray-700 dark:text-gray-300">
                      {{ $masuk->tanggal?->format('d/m/Y') ?? '—' }}
                    </td>
                    <td class="px-3 py-2.5 text-gray-700 dark:text-gray-300">{{ $masuk->akun?->label() ?? '—' }}</td>
                    <td class="px-3 py-2.5 text-gray-600 dark:text-gray-400">{{ $masuk->keterangan ?: '—' }}</td>
                    <td class="px-4 py-2.5 text-right font-bold angka whitespace-nowrap text-emerald-700 dark:text-emerald-400">
                      + {{ Format::rupiah($masuk->jumlah) }}
                    </td>
                    <td class="px-3 py-2.5 text-right">
                      <div class="inline-flex items-center gap-1.5">
                        @if ($bolehUbah)
                          <a href="{{ route('panel.cash-in.edit', ['uangMasuk' => $masuk]) }}"
                            class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2 py-1 text-theme-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700 transition"
                            title="Ubah catatan uang masuk">
                            <svg class="h-3.5 w-3.5 text-gray-500 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                              <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                            </svg>
                            Ubah
                          </a>
                        @endif
                      </div>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif
      </section>

      {{-- Uang Keluar --}}
      <section class="{{ $kelasKartu }} overflow-hidden">
        <div class="{{ $kelasHeader }}">
          <span class="{{ $kelasIkon }}">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6H2.25m0 0v8.25m0 0a60.073 60.073 0 0 0 15.797 2.101c.727.198 1.453-.342 1.453-1.096V6.75A.75.75 0 0 0 18.75 6H18m-1.5-1.5H3.75" />
            </svg>
          </span>
          <div class="flex-1">
            <h3 class="{{ $kelasJudul }}">Riwayat Uang Keluar</h3>
            <p class="{{ $kelasSubjudul }}">
              {{ $uangKeluar->count() }} transaksi &middot; Total {{ Format::rupiah($totalKeluar) }}
            </p>
          </div>
          @if ($bolehUbah)
            <a href="{{ route('panel.cash-out.create') }}"
              class="inline-flex items-center gap-1.5 rounded-lg border border-error-200 bg-error-50 px-3 py-1.5 text-theme-sm font-semibold text-error-700 hover:bg-error-100 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-400 transition">
              + Uang Keluar
            </a>
          @endif
        </div>

        @if ($uangKeluar->isEmpty())
          <p class="px-5 py-8 text-center text-theme-sm text-gray-500 dark:text-gray-400">
            Belum ada uang keluar tercatat untuk SPK ini.
          </p>
        @else
          <div class="overflow-x-auto">
            <table class="w-full text-left text-theme-sm">
              <thead>
                <tr class="border-b border-gray-100 text-theme-xs uppercase text-gray-500 dark:border-gray-800 dark:text-gray-400 bg-gray-50/50 dark:bg-white/[0.01]">
                  <th class="px-4 py-2.5">Tanggal</th>
                  <th class="px-3 py-2.5">Kategori</th>
                  <th class="px-3 py-2.5">Penerima</th>
                  <th class="px-4 py-2.5 text-right">Jumlah</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @foreach ($uangKeluar as $keluar)
                  <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                    <td class="px-4 py-2.5 whitespace-nowrap text-gray-700 dark:text-gray-300">
                      {{ $keluar->tanggal?->format('d/m/Y') ?? '—' }}
                    </td>
                    <td class="px-3 py-2.5 text-gray-700 dark:text-gray-300">{{ $keluar->detail_kategori ?: ($keluar->kategori?->label() ?? '—') }}</td>
                    <td class="px-3 py-2.5 text-gray-600 dark:text-gray-400">{{ $keluar->penerima ?: '—' }}</td>
                    <td class="px-4 py-2.5 text-right font-bold angka whitespace-nowrap text-error-600 dark:text-error-400">
                      − {{ Format::rupiah($keluar->jumlah) }}
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif
      </section>
    </div>

  </div>
</x-layouts.app>
