@php
  use App\Support\Format;

  /*
   * Warna badge ditulis LITERAL (bukan dirangkai dari variabel) supaya ikut
   * terkompilasi Tailwind. Kuncinya = nilai `warnaBadge()` di Enum, jadi
   * warna status tetap satu sumber (Enum StatusSpk/StatusTagihan).
   */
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

  {{-- ============================================================
     KEPALA: ringkasan + penyaring (TailAdmin Style)
     ============================================================ --}}
  <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">

    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-gray-100 px-5 py-4 dark:border-gray-800">
      <div>
        <p class="text-theme-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
          Daftar SPK
        </p>
        <p class="mt-1 text-base font-bold text-gray-900 dark:text-white">
          <span class="angka">{{ Format::angka($ringkas['jumlah']) }}</span> SPK
          @if ($adaPenyaring)
            <span class="text-theme-xs font-normal text-gray-500 dark:text-gray-400">(disaring)</span>
          @endif
        </p>
      </div>

      @if ($bolehUbah)
        <div class="inline-flex items-center overflow-hidden rounded-lg border border-gray-200 shadow-theme-xs dark:border-gray-700">
          <a href="{{ route('panel.spk.create') }}"
            class="inline-flex items-center justify-center font-medium gap-2 bg-brand-600 px-4 py-2.5 text-sm text-white transition hover:bg-brand-700">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            SPK Baru
          </a>
          <a href="{{ route('panel.spk.impor') }}"
            class="inline-flex items-center justify-center font-medium gap-2 border-l border-gray-200 bg-white px-4 py-2.5 text-sm text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12M12 16.5V3" />
            </svg>
            Impor SPK
          </a>
        </div>
      @endif
    </div>

    <div class="bg-gray-50/50 dark:bg-white/[0.01] border-b border-gray-100 dark:border-gray-800 px-5 py-3.5">
      <div class="flex flex-wrap items-center gap-3">
        <div class="relative w-full sm:w-auto sm:min-w-[240px] sm:flex-1">
        <label for="cari-spk" class="sr-only">Cari di tabel ini</label>
        <svg class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-gray-500 dark:text-gray-400" fill="none"
          viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round"
            d="m21 21-4.35-4.35M17 11a6 6 0 1 1-12 0 6 6 0 0 1 12 0Z" />
        </svg>
        <input id="cari-spk" type="search" wire:model.live.debounce.300ms="cari"
          placeholder="Cari nomor, pekerjaan, mitra, lokasi..."
          class="h-10 w-full rounded-lg border border-gray-300 bg-white pr-4 pl-10 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800">
      </div>

      <x-common.filter-tanggal id="tanggal-spk" mode="livewire" :tanggal="$tanggal" :lebar="'sm:w-40'" />

      <label class="sr-only" for="saring-status">Status SPK</label>
      <select id="saring-status" wire:model.live="status"
        class="h-10 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:focus:border-brand-800">
        <option value="">Semua status SPK</option>
        @foreach ($opsiStatus as $nilai => $label)
          <option value="{{ $nilai }}">{{ $label }}</option>
        @endforeach
      </select>

      <label class="sr-only" for="saring-antar">Status pengantaran</label>
      <select id="saring-antar" wire:model.live="antar"
        class="h-10 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:focus:border-brand-800">
        <option value="">Semua pengantaran</option>
        @foreach ($opsiStatusAntar as $nilai => $label)
          <option value="{{ $nilai }}">{{ $label }}</option>
        @endforeach
      </select>

      @if ($adaPenyaring)
        <button type="button" wire:click="bersihkan"
          class="h-10 rounded-lg border border-gray-200 bg-white px-3 text-sm font-medium text-gray-600 hover:bg-gray-50 hover:text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 transition">
          Bersihkan
        </button>
      @endif

      <span wire:loading.delay
        class="ml-auto hidden items-center gap-1.5 text-theme-xs text-gray-500 sm:flex dark:text-gray-400">
        <span class="inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-gray-300 border-t-brand-500"></span>
        Memuat data...
      </span>
      </div>

      <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-gray-200/70 pt-3 dark:border-gray-700/60">
        <x-common.filter-periode :periode="$periode" />
      </div>
    </div>

    {{-- ========================================================
       TABEL (layar sedang ke atas) - Fit 1 slide tanpa scroll
       ======================================================== --}}
    @if ($daftar->isEmpty())
      <div class="border-t border-gray-100 px-6 py-12 text-center dark:border-gray-800">
        <p class="text-theme-sm font-medium text-gray-900 dark:text-white">Tidak ada SPK yang cocok</p>
        <p class="mt-1 text-theme-xs text-gray-500 dark:text-gray-400">Ubah kata kunci atau penyaringnya.</p>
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
    <div class="hidden md:block overflow-x-auto">
      <table class="w-full text-theme-sm">
        <thead>
          <tr
            class="border-b border-gray-100 bg-gray-100/70 text-theme-sm font-semibold uppercase tracking-wide text-gray-600 dark:border-gray-800 dark:bg-white/[0.03] dark:text-gray-300">
            <th class="px-4 py-3 text-left font-medium">
              <button type="button" wire:click="urutkan('nomor_spk')"
                class="inline-flex items-center gap-1 hover:text-gray-800 dark:hover:text-gray-200">
                SPK & Mitra
                @if ($urut === 'nomor_spk')
                  <span class="text-brand-600 dark:text-brand-400" aria-hidden="true">{{ $arah === 'asc' ? '↑' : '↓' }}</span>
                @else
                  <span class="text-gray-300 dark:text-gray-700" aria-hidden="true">⇅</span>
                @endif
              </button>
            </th>
            <th class="px-3 py-3 text-left font-medium">Pekerjaan & Lokasi</th>
            <th class="px-3 py-3 text-left font-medium">
              <button type="button" wire:click="urutkan('tanggal_akhir')"
                class="inline-flex items-center gap-1 whitespace-nowrap hover:text-gray-800 dark:hover:text-gray-200">
                Waktu / Tenggat
                @if ($urut === 'tanggal_akhir')
                  <span class="text-brand-600 dark:text-brand-400" aria-hidden="true">{{ $arah === 'asc' ? '↑' : '↓' }}</span>
                @else
                  <span class="text-gray-300 dark:text-gray-700" aria-hidden="true">⇅</span>
                @endif
              </button>
            </th>
            <th class="px-3 py-3 text-right font-medium">
              <button type="button" wire:click="urutkan('nilai_spk')"
                class="inline-flex items-center gap-1 whitespace-nowrap hover:text-gray-800 dark:hover:text-gray-200">
                Nilai Kontrak
                @if ($urut === 'nilai_spk')
                  <span class="text-brand-600 dark:text-brand-400" aria-hidden="true">{{ $arah === 'asc' ? '↑' : '↓' }}</span>
                @else
                  <span class="text-gray-300 dark:text-gray-700" aria-hidden="true">⇅</span>
                @endif
              </button>
            </th>
            @if ($bolehUbah)
              <th class="px-4 py-3 text-right align-top font-medium">Aksi</th>
            @endif
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
          @foreach ($daftar as $spk)
            @php
              $sisa = $spk->sisaTenggatHari();
            @endphp
            <tr wire:key="spk-row-{{ $spk->id }}" class="even:bg-gray-50/40 dark:even:bg-white/[0.02] hover:bg-gray-100/60 dark:hover:bg-white/[0.04] transition-colors">
              {{-- SPK & Mitra --}}
              <td class="px-4 py-3 align-top">
                <a href="{{ route('panel.spk.show', $spk) }}" title="Klik untuk melihat detail SPK {{ $spk->nomorAsal() }}"
                  class="angka block font-semibold text-blue-600 hover:underline dark:text-blue-400">
                  {{ $spk->nomorAsal() }}
                </a>
                <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-theme-xs text-gray-500 dark:text-gray-400">
                  <span class="{{ $badge($spk->dikerjakan_oleh?->warnaBadge()) }} rounded px-1.5 py-0.5 text-theme-xs font-medium">
                    {{ $spk->dikerjakan_oleh?->labelPendek() ?? '—' }}
                  </span>
                </div>
              </td>

              {{-- Pekerjaan & Lokasi --}}
              <td class="px-3 py-3 align-top">
                <p class="text-gray-900 dark:text-gray-100 font-medium">{{ $spk->nama_pekerjaan }}</p>
                @if (filled($spk->lokasi))
                  <span class="mt-1 inline-flex max-w-full items-center gap-1 rounded-md bg-gray-100 px-1.5 py-0.5 text-theme-xs font-medium text-gray-700 dark:bg-white/[0.06] dark:text-gray-200"
                    title="Lokasi pekerjaan: {{ $spk->lokasi }}">
                    <svg class="h-3.5 w-3.5 shrink-0 text-error-500 dark:text-error-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 21s7-6.1 7-11a7 7 0 1 0-14 0c0 4.9 7 11 7 11Z" />
                      <circle cx="12" cy="10" r="2.5" stroke-width="1.8" />
                    </svg>
                    <span class="truncate">{{ $spk->lokasi }}</span>
                  </span>
                @else
                  <span class="mt-1 inline-flex items-center gap-1 text-theme-xs text-gray-500 dark:text-gray-400" title="Lokasi belum diisi">
                    <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 21s7-6.1 7-11a7 7 0 1 0-14 0c0 4.9 7 11 7 11Z" />
                      <circle cx="12" cy="10" r="2.5" stroke-width="1.8" />
                    </svg>
                    Belum diisi
                  </span>
                @endif
              </td>

              {{-- Waktu & Tenggat --}}
              <td class="px-3 py-3 align-top text-theme-xs">
                <span class="block whitespace-nowrap text-gray-500 dark:text-gray-400">
                  Mulai: {{ $spk->tanggal_spk?->format('d/m/Y') ?? '—' }}
                </span>
                @if ($spk->tenggatEfektif())
                  <span class="mt-0.5 block whitespace-nowrap font-semibold {{ $sisa !== null && $sisa < 0 ? 'text-error-600 dark:text-error-400' : ($sisa !== null && $sisa <= 14 ? 'text-warning-700 dark:text-warning-500' : 'text-gray-700 dark:text-gray-300') }}"
                    title="@if ($sisa !== null) {{ $sisa < 0 ? 'Lewat ' . abs($sisa) . ' hari' : 'Sisa ' . $sisa . ' hari' }} @endif">
                    Tenggat: {{ $spk->tenggatEfektif()?->format('d/m/Y') }}
                  </span>
                @endif
              </td>

              {{-- Nilai SPK --}}
              <td class="angka px-3 py-3 text-right align-top font-bold whitespace-nowrap tabular-nums text-gray-900 dark:text-white">
                {{ Format::rupiah($spk->nilai_spk) }}
                <span class="block text-theme-xs font-normal {{ $spk->sisaTagih() > 0.01 ? 'text-error-600 dark:text-error-400' : 'text-emerald-700 dark:text-emerald-400' }} mt-0.5">Sisa: {{ Format::rupiah($spk->sisaTagih()) }}</span>
              </td>

              {{-- Aksi: Hanya Ubah (Detail cukup klik SPK, Status ada di menu status) --}}
              @if ($bolehUbah)
                <td class="px-4 py-3 align-top text-right whitespace-nowrap">
                  <a href="{{ route('panel.spk.edit', ['spk' => $spk, 'asal' => 'list']) }}"
                    class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-theme-xs font-semibold text-gray-700 shadow-theme-xs hover:bg-gray-50 hover:text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700 transition"
                    title="Ubah Data SPK">
                    <svg class="h-3.5 w-3.5 text-gray-500 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                    </svg>
                    Ubah
                  </a>
                </td>
              @endif
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    {{-- ========================================================
       KARTU (ponsel) - tabel 860px tidak mungkin dibaca di 375px
       ======================================================== --}}
    <ul class="divide-y divide-gray-100 md:hidden dark:divide-gray-800">
      @foreach ($daftar as $spk)
        @php
          $sisa = $spk->sisaTenggatHari();
        @endphp
        <li wire:key="spk-card-{{ $spk->id }}" class="p-4 space-y-2.5">
          <div class="flex items-start justify-between gap-3">
            <a href="{{ route('panel.spk.show', $spk) }}"
              class="angka text-theme-sm font-semibold text-blue-600 dark:text-blue-400">
              {{ $spk->nomorAsal() }}
            </a>
          </div>

          <p class="mt-1 line-clamp-2 text-theme-sm text-gray-900 dark:text-gray-100">
            {{ $spk->nama_pekerjaan }}</p>

          @if (filled($spk->lokasi))
            <span class="mt-1 inline-flex max-w-full items-center gap-1 rounded-md bg-gray-100 px-1.5 py-0.5 text-theme-xs font-medium text-gray-700 dark:bg-white/[0.06] dark:text-gray-200">
              <svg class="h-3.5 w-3.5 shrink-0 text-error-500 dark:text-error-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 21s7-6.1 7-11a7 7 0 1 0-14 0c0 4.9 7 11 7 11Z" />
                <circle cx="12" cy="10" r="2.5" stroke-width="1.8" />
              </svg>
              <span class="truncate">{{ $spk->lokasi }}</span>
            </span>
          @endif

          <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-theme-xs text-gray-500 dark:text-gray-400">
            <span>{{ $spk->dikerjakan_oleh?->labelPendek() ?? '—' }}</span>
            @if ($sisa !== null)
              <span class="text-gray-300 dark:text-gray-700">·</span>
              <span
                class="{{ $sisa < 0 ? 'font-medium text-error-600 dark:text-error-400' : ($sisa <= 14 ? 'font-medium text-warning-700 dark:text-warning-500' : '') }}">
                {{ $sisa < 0 ? 'lewat ' . abs($sisa) . ' hari' : $sisa . ' hari lagi' }}
              </span>
            @endif
          </div>

          <div class="mt-2.5 flex items-center justify-between pt-2 border-t border-gray-100 dark:border-gray-800">
            <p class="angka text-theme-sm font-semibold text-gray-900 dark:text-white">
              {{ Format::rupiah($spk->nilai_spk) }}
            </p>
            <div class="flex items-center gap-2">
              <a href="{{ route('panel.spk.show', $spk) }}"
                class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1 text-theme-xs font-semibold text-brand-600 dark:border-gray-700 dark:bg-gray-800 dark:text-brand-400">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                  <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                </svg>
                Detail
              </a>
              @if ($bolehUbah)
                <a href="{{ route('panel.spk.edit', ['spk' => $spk, 'asal' => 'list']) }}"
                  class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1 text-theme-xs font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                  <svg class="h-3.5 w-3.5 text-gray-500 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                  </svg>
                  Ubah
                </a>
              @endif
            </div>
          </div>
        </li>
      @endforeach
    </ul>

    @if (! $semua && $ringkas['jumlah'] > 50)
      <div class="flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 px-4 py-3 dark:border-gray-800">
        <p class="text-theme-xs text-gray-500 dark:text-gray-400">
          Menampilkan 50 dari {{ Format::angka($ringkas['jumlah']) }} SPK.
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
</div>
