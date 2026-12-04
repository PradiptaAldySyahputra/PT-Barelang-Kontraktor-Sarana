@php
  use App\Support\Format;
  use App\Support\Nota;

  $kelasBadge = [
    'gray' => 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300',
    'info' => 'bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300',
    'primary' => 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300',
    'success' => 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500',
    'warning' => 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-500',
    'danger' => 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-500',
  ];
  $badge = static fn (?string $warna): string => $kelasBadge[$warna ?? 'gray'] ?? $kelasBadge['gray'];
@endphp

<div>
  <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">

    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-gray-100 px-5 py-4 dark:border-gray-800">
      <div class="min-w-0">
        <div class="flex items-center gap-3.5">
          <span class="hidden shrink-0 sm:inline-flex h-11 w-11 items-center justify-center rounded-xl bg-error-50 text-error-600 dark:bg-error-500/10 dark:text-error-400">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z" />
            </svg>
          </span>
          <div class="min-w-0">
            <p class="text-theme-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
              Total Uang Keluar (terfilter)
            </p>
            <p class="mt-1 truncate text-2xl font-bold angka text-error-600 dark:text-error-400">
              {{ Format::rupiah($ringkas['total']) }}
            </p>
            <p class="mt-0.5 text-theme-xs text-gray-500 dark:text-gray-400">
              dari {{ Format::angka($ringkas['jumlah']) }} transaksi
            </p>
          </div>
        </div>

        @if (filled($ringkas['perAkun']))
          <div class="mt-3 flex flex-wrap items-center gap-2">
            @foreach ($opsiAkun as $nilai => $label)
              @php $sub = (float) ($ringkas['perAkun'][$nilai] ?? 0); @endphp
              @if ($sub > 0)
                <span class="inline-flex items-center gap-1.5 rounded-lg border border-error-100 bg-error-50/60 px-2.5 py-1 text-theme-xs dark:border-error-500/20 dark:bg-error-500/10">
                  <span class="font-medium text-gray-500 dark:text-gray-400">{{ $label }}</span>
                  <span class="font-bold angka text-error-600 dark:text-error-400">{{ Format::rupiah($sub) }}</span>
                </span>
              @endif
            @endforeach
          </div>
        @endif
      </div>

      @if ($bolehUbah)
        <div class="flex items-center gap-2">
          <a href="{{ route('panel.cash-out.create') }}"
            class="inline-flex items-center justify-center font-medium gap-2 rounded-lg transition px-4 py-2.5 text-sm bg-brand-600 text-white shadow-theme-xs hover:bg-brand-700">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            Catat Uang Keluar
          </a>
        </div>
      @endif
    </div>

    <div class="bg-gray-50/50 dark:bg-white/[0.01] border-b border-gray-100 dark:border-gray-800 px-5 py-3.5">
      <div class="flex flex-wrap items-center gap-3">
        <div class="relative w-full sm:w-72">
        <label for="cari-keluar" class="sr-only">Cari di tabel ini</label>
        <svg class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-gray-500 dark:text-gray-400" fill="none"
          viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round"
            d="m21 21-4.35-4.35M17 11a6 6 0 1 1-12 0 6 6 0 0 1 12 0Z" />
        </svg>
        <input id="cari-keluar" type="search" wire:model.live.debounce.300ms="cari"
          placeholder="Cari keterangan, penerima, nomor SPK..."
          class="h-10 w-full rounded-lg border border-gray-300 bg-white pr-4 pl-10 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800">
      </div>

            <x-common.filter-tanggal id="tanggal-keluar" mode="livewire" :tanggal="$tanggal" />

      <label class="sr-only" for="keluar-akun">Kas/Bank</label>
      <select id="keluar-akun" wire:model.live="akun"
        class="h-10 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:focus:border-brand-800">
        <option value="">Semua akun</option>
        @foreach ($opsiAkun as $nilai => $label)
          <option value="{{ $nilai }}">{{ $label }}</option>
        @endforeach
      </select>

      <label class="sr-only" for="keluar-kategori">Kategori</label>
      <select id="keluar-kategori" wire:model.live="kategori"
        class="h-10 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:focus:border-brand-800">
        <option value="">Semua kategori</option>
        @foreach ($opsiKategori as $nilai => $label)
          <option value="{{ $nilai }}">{{ $label }}</option>
        @endforeach
      </select>

      <label class="sr-only" for="keluar-sumber">Sumber</label>
      <select id="keluar-sumber" wire:model.live="sumber"
        class="h-10 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:focus:border-brand-800">
        <option value="">Semua sumber</option>
        <option value="spk">Terhubung SPK</option>
        <option value="luar">Tanpa SPK</option>
      </select>


      @if ($adaPenyaring)
        <button type="button" wire:click="bersihkan"
          class="h-10 rounded-lg border border-gray-200 bg-white px-3 text-sm font-medium text-gray-600 hover:bg-gray-50 hover:text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 transition">
          Bersihkan
        </button>
      @endif
      </div>

      <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-gray-200/70 pt-3 dark:border-gray-700/60">
        <x-common.filter-periode :periode="$periode" />
      </div>
    </div>

    @if ($daftar->isEmpty())
      <div class="border-t border-gray-100 px-6 py-12 text-center dark:border-gray-800">
        <p class="text-theme-sm font-medium text-gray-900 dark:text-white">Tidak ada transaksi uang keluar yang cocok</p>
        <p class="mt-1 text-theme-xs text-gray-500 dark:text-gray-400">Ubah filter tanggal, akun, kategori, atau kata kunci pencarian.</p>
        @if ($adaPenyaring)
          <button type="button" wire:click="bersihkan"
            class="mt-4 inline-flex h-9 items-center gap-1 rounded-lg border border-gray-300 bg-white px-3 text-theme-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700 transition">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
            </svg>
            Reset Filter
          </button>
        @endif
      </div>
    @else
      <div class="hidden md:block overflow-x-auto border-t border-gray-100 dark:border-gray-800">
        <table class="w-full text-left">
          <thead>
            <tr class="border-b border-gray-100 bg-gray-100/70 text-theme-sm font-semibold uppercase tracking-wide text-gray-600 dark:border-gray-800 dark:bg-white/[0.03] dark:text-gray-300">
              <th class="px-4 py-2.5 whitespace-nowrap">
                <button type="button" wire:click="urutkan('tanggal')" class="inline-flex items-center gap-1 hover:text-gray-900 dark:hover:text-white">
                  Tanggal
                  @if ($urut === 'tanggal')
                    <span class="text-brand-600 dark:text-brand-400" aria-hidden="true">{{ $arah === 'asc' ? '↑' : '↓' }}</span>
                  @else
                    <span class="text-gray-300 dark:text-gray-700" aria-hidden="true">⇅</span>
                  @endif
                </button>
              </th>
              <th class="px-3 py-2.5 whitespace-nowrap">Akun</th>
              <th class="px-3 py-2.5">Kategori</th>
              <th class="px-3 py-2.5">Penerima / Keperluan</th>
              <th class="px-3 py-2.5">SPK</th>
              <th class="px-3 py-2.5 text-right">
                <button type="button" wire:click="urutkan('jumlah')" class="inline-flex items-center gap-1 hover:text-gray-900 dark:hover:text-white">
                  Jumlah Keluar
                  @if ($urut === 'jumlah')
                    <span class="text-brand-600 dark:text-brand-400" aria-hidden="true">{{ $arah === 'asc' ? '↑' : '↓' }}</span>
                  @else
                    <span class="text-gray-300 dark:text-gray-700" aria-hidden="true">⇅</span>
                  @endif
                </button>
              </th>
              @if ($bolehUbah)
                <th class="px-4 py-2.5 text-right align-top">Aksi</th>
              @endif
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 text-theme-sm dark:divide-gray-800">
            @foreach ($daftar as $trx)
              <tr wire:key="keluar-{{ $trx->id }}" class="align-top even:bg-gray-50/40 dark:even:bg-white/[0.015] hover:bg-gray-100/60 dark:hover:bg-white/[0.03] transition-colors">
                <td class="px-4 py-2.5 whitespace-nowrap text-theme-xs">
                  <span class="block font-semibold text-gray-800 dark:text-gray-200">
                    {{ $trx->tanggal?->format('d/m/Y') ?? '—' }}
                  </span>
                </td>
                <td class="px-3 py-2.5 whitespace-nowrap">
                  <span class="inline-flex rounded px-1.5 py-0.5 text-theme-xs font-medium {{ $badge($trx->akun?->warnaBadge()) }}">
                    {{ $trx->akun?->label() ?? 'Kas' }}
                  </span>
                </td>
                <td class="px-3 py-2.5">
                  <span class="inline-flex rounded px-1.5 py-0.5 text-theme-xs font-semibold {{ $badge($trx->kategori?->warnaBadge()) }}">
                    {{ $trx->kategori?->label() ?? 'Lainnya' }}
                  </span>
                  @if (filled($trx->detail_kategori))
                    <p class="mt-0.5 truncate text-theme-xs text-gray-600 dark:text-gray-300" title="{{ $trx->detail_kategori }}">
                      {{ $trx->detail_kategori }}
                    </p>
                  @endif
                </td>
                <td class="px-3 py-2.5">
                  <p class="font-medium text-gray-900 dark:text-white" title="{{ $trx->penerima }}">
                    {{ $trx->penerima ?: '—' }}
                  </p>
                  @if (filled($trx->keterangan))
                    <p class="mt-0.5 line-clamp-1 text-theme-xs text-gray-500 dark:text-gray-400" title="{{ $trx->keterangan }}">
                      {{ $trx->keterangan }}
                    </p>
                  @endif
                </td>
                <td class="px-3 py-2.5 whitespace-nowrap">
                  @if ($trx->spk)
                    <a href="{{ route('panel.spk.show', $trx->spk) }}" class="text-theme-sm font-medium text-blue-600 hover:underline dark:text-blue-400"
                      title="{{ $trx->spk->nomor_spk === 'no spk' ? $trx->spk->nomorAsal() : $trx->spk->nomor_spk }}">
                      {{ $trx->spk->nomor_spk === 'no spk' ? $trx->spk->nomorAsal() : $trx->spk->nomor_spk }}
                    </a>
                  @else
                    <span class="text-theme-xs text-gray-500 dark:text-gray-400">Operasional</span>
                  @endif
                </td>
                <td class="px-3 py-2.5 text-right align-top whitespace-nowrap">
                  <span class="angka block font-bold tabular-nums text-error-600 dark:text-error-400">
                    − {{ Format::rupiah($trx->jumlah) }}
                  </span>
                </td>
                @if ($bolehUbah)
                  <td class="px-4 py-2.5 text-right align-top whitespace-nowrap">
                    <div class="inline-flex items-center justify-end gap-1.5">
                      @if ($trx->trashed())
                        <form method="POST" action="{{ route('panel.cash-out.restore', $trx->id) }}">
                          @csrf
                          <button type="submit"
                            class="inline-flex items-center gap-1 rounded-lg border border-success-200 bg-success-50 px-2.5 py-1 text-theme-xs font-semibold text-success-700 hover:bg-success-100 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-400 transition">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                              <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                            </svg>
                            Pulihkan
                          </button>
                        </form>
                      @else
                        <a href="{{ route('panel.cash-out.edit', $trx) }}"
                          class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1 text-theme-xs font-semibold text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700 transition"
                          title="Ubah Uang Keluar">
                          <svg class="h-3.5 w-3.5 text-gray-500 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                          </svg>
                          Ubah
                        </a>
                        <form method="POST" action="{{ route('panel.cash-out.destroy', $trx) }}"
                          onsubmit="return konfirmasiAksi(this, 'Hapus catatan uang keluar senilai {{ Format::rupiah($trx->jumlah) }}? Data masih bisa dipulihkan dari tempat sampah.');" class="inline">
                          @csrf
                          @method('DELETE')
                          <button type="submit"
                            class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-theme-xs font-medium text-error-600 hover:bg-error-50 dark:text-error-400 dark:hover:bg-error-500/10 transition"
                            title="Hapus Uang Keluar">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                              <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                            </svg>
                            Hapus
                          </button>
                        </form>
                      @endif
                    </div>
                  </td>
                @endif
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      {{-- Mobile Cards (md:hidden) --}}
      <ul class="divide-y divide-gray-100 md:hidden dark:divide-gray-800 border-t border-gray-100 dark:border-gray-800">
        @foreach ($daftar as $trx)
          <li wire:key="keluar-m-{{ $trx->id }}" class="px-4 py-3.5 space-y-2">
            <div class="flex items-start justify-between gap-2">
              <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-theme-xs font-semibold text-gray-800 dark:text-gray-200">
                  {{ $trx->tanggal?->format('d/m/Y') ?? '—' }}
                </span>
                <span class="inline-flex rounded px-1.5 py-0.5 text-theme-xs font-medium {{ $badge($trx->akun?->warnaBadge()) }}">
                  {{ $trx->akun?->label() ?? 'Kas' }}
                </span>
                <span class="inline-flex rounded px-1.5 py-0.5 text-theme-xs font-semibold {{ $badge($trx->kategori?->warnaBadge()) }}">
                  {{ $trx->kategori?->label() ?? 'Lainnya' }}
                </span>
              </div>
              <span class="angka text-theme-xs font-bold text-error-600 dark:text-error-400">
                − {{ Format::rupiah($trx->jumlah) }}
              </span>
            </div>

            <p class="text-theme-xs font-medium text-gray-900 dark:text-white">
              {{ $trx->penerima ?: ($trx->keterangan ?: '—') }}
            </p>
            @if (filled($trx->keterangan) && filled($trx->penerima))
              <p class="text-theme-xs text-gray-500 dark:text-gray-400 line-clamp-1">{{ $trx->keterangan }}</p>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-2 text-theme-xs text-gray-500 dark:text-gray-400">
              @if ($trx->spk)
                <a href="{{ route('panel.spk.show', $trx->spk) }}" class="font-semibold text-blue-600 dark:text-blue-400">
                  {{ $trx->spk->nomor_spk === 'no spk' ? $trx->spk->nomorAsal() : $trx->spk->nomor_spk }}
                </a>
              @else
                <span>Operasional</span>
              @endif
            </div>

            @if ($bolehUbah)
              <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                @if ($trx->trashed())
                  <form method="POST" action="{{ route('panel.cash-out.restore', $trx->id) }}">
                    @csrf
                    <button type="submit"
                      class="inline-flex items-center gap-1 rounded-lg border border-success-200 bg-success-50 px-2.5 py-1 text-theme-xs font-semibold text-success-700">
                      <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                      </svg>
                      Pulihkan
                    </button>
                  </form>
                @else
                  <a href="{{ route('panel.cash-out.edit', $trx) }}"
                    class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1 text-theme-xs font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                    <svg class="h-3.5 w-3.5 text-gray-500 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                    </svg>
                    Ubah
                  </a>
                  <form method="POST" action="{{ route('panel.cash-out.destroy', $trx) }}"
                    onsubmit="return konfirmasiAksi(this, 'Hapus catatan uang keluar senilai {{ Format::rupiah($trx->jumlah) }}? Data masih bisa dipulihkan dari tempat sampah.');" class="inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                      class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-theme-xs font-medium text-error-600 dark:text-error-400">
                      <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                      </svg>
                      Hapus
                    </button>
                  </form>
                @endif
              </div>
            @endif
          </li>
        @endforeach
      </ul>

      @if (! $semua && $ringkas['jumlah'] > 50)
        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 px-4 py-3 dark:border-gray-800">
          <p class="text-theme-xs text-gray-500 dark:text-gray-400">
            Menampilkan 50 dari {{ Format::angka($ringkas['jumlah']) }} transaksi.
          </p>
          <button type="button" wire:click="$set('semua', true)"
            class="text-theme-xs font-semibold text-brand-600 hover:underline dark:text-brand-400">
            Tampilkan Semua
          </button>
        </div>
      @endif
    @endif
  </div>
</div>