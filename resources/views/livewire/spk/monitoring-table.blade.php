@php
  use App\Support\Format;
  use App\Enums\StatusTagihan;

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

<div x-data="{
  statusModal: false,
  statusSpkId: null,
  statusSpkLabel: '',
  statusPilih: '',
  tagihanModal: false,
  tagihanSpkId: null,
  tagihanSpkLabel: '',
  tagihanSpkLunas: false,
  tagihanSpkSisa: '',
  tagihanPilih: '',
  bukaStatusModal(spkId, label) {
    this.statusSpkId = spkId;
    this.statusSpkLabel = label;
    this.statusModal = true;
  },
  bukaTagihanModal(spkId, label, sudahLunas, sisa) {
    this.tagihanSpkId = spkId;
    this.tagihanSpkLabel = label;
    this.tagihanSpkLunas = !!sudahLunas;
    this.tagihanSpkSisa = sisa;
    this.tagihanPilih = '';
    this.tagihanModal = true;
  }
}">
  <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">

    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-800">
      <p class="text-base font-bold text-gray-900 dark:text-white">
        <span class="angka">{{ Format::angka($ringkas['jumlah']) }}</span> SPK
        @if ($adaPenyaring)
          <span class="text-theme-xs font-normal text-gray-500 dark:text-gray-400">(disaring)</span>
        @endif
      </p>
    </div>

    <div class="bg-gray-50/50 dark:bg-white/[0.01] border-b border-gray-100 dark:border-gray-800 px-5 py-3.5">
      <div class="flex flex-wrap items-center gap-3">
        <div class="relative w-full sm:w-auto sm:min-w-[240px] sm:flex-1">
        <label for="cari-monitoring" class="sr-only">Cari di tabel ini</label>
        <svg class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-gray-500 dark:text-gray-400" fill="none"
          viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round"
            d="m21 21-4.35-4.35M17 11a6 6 0 1 1-12 0 6 6 0 0 1 12 0Z" />
        </svg>
        <input id="cari-monitoring" type="search" wire:model.live.debounce.300ms="cari"
          placeholder="Cari nomor, pekerjaan, lokasi, mitra..."
          class="h-10 w-full rounded-lg border border-gray-300 bg-white pr-4 pl-10 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800">
      </div>

      <x-common.filter-tanggal id="tanggal-monitoring" mode="livewire" :tanggal="$tanggal" :lebar="'sm:w-40'" />

      @if ($mode === 'status')
        <label class="sr-only" for="saring-status">Status pekerjaan</label>
        <select id="saring-status" wire:model.live="status"
          class="h-10 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:focus:border-brand-800">
          <option value="">Semua status</option>
          @foreach ($opsiStatus as $nilai => $label)
            <option value="{{ $nilai }}">{{ $label }}</option>
          @endforeach
        </select>
      @endif

      @if ($mode !== 'status')
        <label class="sr-only" for="saring-tagihan">Status tagihan</label>
        <select id="saring-tagihan" wire:model.live="tagihan"
          class="h-10 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:focus:border-brand-800">
          <option value="">Semua tagihan</option>
          @foreach ($opsiTagihan as $nilai => $label)
            <option value="{{ $nilai }}">{{ $label }}</option>
          @endforeach
        </select>
      @endif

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

    @if ($daftar->isEmpty())
      <div class="border-t border-gray-100 px-6 py-12 text-center dark:border-gray-800">
        <p class="text-theme-sm font-medium text-gray-900 dark:text-white">Tidak ada SPK di menu ini.</p>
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
      {{-- Desktop Table: 100% Fit Tanpa Scroll Samping --}}
      <div class="hidden md:block overflow-x-auto border-t border-gray-100 dark:border-gray-800">
        <table class="w-full text-left text-theme-sm">
          <thead>
            <tr class="border-b border-gray-100 bg-gray-100/70 text-theme-sm font-semibold uppercase tracking-wide text-gray-600 dark:border-gray-800 dark:bg-white/[0.03] dark:text-gray-300">
              <th class="px-4 py-3">
                <button type="button" wire:click="urutkan('nomor_spk')" class="inline-flex items-center gap-1 hover:text-gray-900 dark:hover:text-white">
                  SPK & Mitra
                  @if ($urut === 'nomor_spk')
                    <span class="text-brand-600 dark:text-brand-400" aria-hidden="true">{{ $arah === 'asc' ? '↑' : '↓' }}</span>
                  @else
                    <span class="text-gray-300 dark:text-gray-700" aria-hidden="true">⇅</span>
                  @endif
                </button>
              </th>
              <th class="px-3 py-3">Pekerjaan & Tenggat</th>
              <th class="px-3 py-3">{{ match ($mode) {
                'status' => 'Status',
                'billing' => 'Tagihan',
                default => 'Status & Tagihan',
              } }}</th>
              @if ($mode === 'billing')
                <th class="px-3 py-3 text-right">
                  <button type="button" wire:click="urutkan('nilai_spk')" class="inline-flex items-center gap-1 whitespace-nowrap hover:text-gray-900 dark:hover:text-white">
                    Sisa Piutang
                    @if ($urut === 'nilai_spk')
                      <span class="text-brand-600 dark:text-brand-400" aria-hidden="true">{{ $arah === 'asc' ? '↑' : '↓' }}</span>
                    @else
                      <span class="text-gray-300 dark:text-gray-700" aria-hidden="true">⇅</span>
                    @endif
                  </button>
                </th>
              @endif
              @if ($bolehUbah)
                <th class="px-4 py-3 text-right align-top">Aksi</th>
              @endif
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 text-theme-sm dark:divide-gray-800">
            @foreach ($daftar as $spk)
              @php
                $sisa = $spk->sisaTenggatHari();
                $belum = $spk->sisaTagih();
              @endphp
              <tr wire:key="mon-{{ $spk->id }}" class="align-top even:bg-gray-50/40 dark:even:bg-white/[0.015] hover:bg-gray-100/60 dark:hover:bg-white/[0.03] transition-colors">
                {{-- SPK & Mitra --}}
                <td class="px-4 py-3 align-top">
                  <a href="{{ route('panel.spk.show', ['spk' => $spk, 'asal' => $asal]) }}"
                    class="angka block font-semibold text-blue-600 hover:underline dark:text-blue-400"
                    title="Klik untuk membuka detail SPK {{ $spk->nomorAsal() }}">
                    {{ $spk->nomorAsal() }}
                  </a>
                  @if ($spk->dikerjakan_oleh)
                    <span class="mt-1 inline-flex rounded px-1.5 py-0.5 text-theme-xs font-semibold {{ $badge($spk->dikerjakan_oleh?->warnaBadge()) }}">
                      {{ $spk->dikerjakan_oleh?->labelPendek() }}
                    </span>
                  @endif
                </td>

                {{-- Pekerjaan & Tenggat --}}
                <td class="px-3 py-3 align-top">
                  <p class="text-gray-900 dark:text-gray-100 font-medium">{{ $spk->nama_pekerjaan }}</p>
                  <div class="mt-1 flex flex-wrap items-center gap-1.5 text-theme-xs">
                    @if ($spk->tenggatEfektif())
                      <span class="text-gray-500 dark:text-gray-400">Tenggat:</span>
                      <span class="font-semibold {{ $sisa !== null && $sisa < 0 ? 'text-error-600 dark:text-error-400' : ($sisa !== null && $sisa <= 14 ? 'text-warning-700 dark:text-warning-500' : 'text-gray-700 dark:text-gray-300') }}"
                        title="{{ $sisa === null ? '' : ($sisa < 0 ? 'Lewat '.abs($sisa).' hari' : 'Sisa '.$sisa.' hari') }}">
                        {{ $spk->tenggatEfektif()?->format('d/m/Y') }}
                      </span>
                      @if ($sisa !== null && $sisa < 0)
                        <span class="text-theme-xs rounded px-1 font-bold bg-error-50 text-error-700 dark:bg-error-500/20 dark:text-error-400">
                          Lewat {{ abs($sisa) }} hari
                        </span>
                      @endif
                    @endif
                  </div>
                </td>

                {{-- Status / Tagihan: tiap menu hanya menampilkan bagiannya --}}
                <td class="px-3 py-3 align-top whitespace-nowrap">
                  <div class="space-y-1">
                    @if ($mode === 'status')
                      <div>
                        <span class="inline-flex rounded-md px-2 py-0.5 text-theme-sm font-semibold {{ $badge($spk->status_spk?->warnaBadge()) }}">
                          {{ $spk->status_spk?->label() ?? 'Draft' }}
                        </span>
                      </div>
                    @endif
                    @if ($mode !== 'status')
                      <div>
                        <span class="inline-flex rounded-md px-2 py-0.5 text-theme-sm font-semibold {{ $badge($spk->status_tagihan?->warnaBadge()) }}">
                          {{ $spk->status_tagihan?->labelPendek() ?? 'Belum ditagih' }}
                        </span>
                        @if ($mode === 'billing' && $spk->status_tagihan?->value !== StatusTagihan::Dibayar->value)
                          @php
                            $agingHari = (int) ($spk->updated_at ? $spk->updated_at->diffInDays(now()) : 0);
                          @endphp
                          <p class="mt-0.5 text-theme-xs {{ $agingHari > 30 ? 'font-semibold text-error-600 dark:text-error-400' : 'text-gray-500 dark:text-gray-400' }}">
                            Tertahan {{ $agingHari }} hari
                          </p>
                        @endif
                      </div>
                    @endif
                  </div>
                </td>

                {{-- Sisa Piutang (hanya di mode tagihan aktif) --}}
                @if ($mode === 'billing')
                  <td class="px-3 py-3 text-right align-top whitespace-nowrap tabular-nums">
                    <span class="angka block font-bold {{ $belum > 0.01 ? 'text-error-600 dark:text-error-400' : 'text-emerald-700 dark:text-emerald-400' }}">
                      {{ Format::rupiah($belum) }}
                    </span>
                  </td>
                @endif

                {{-- Aksi: Terpisah Sesuai Konteks Menu --}}
                @if ($bolehUbah)
                  <td class="px-4 py-3 text-right align-top whitespace-nowrap">
                    <div class="inline-flex items-center justify-end gap-1.5">
                      @if ($mode === 'status')
                        @if ($spk->status_tagihan?->value === StatusTagihan::Dibayar->value)
                          <a href="{{ route('panel.spk.monitoring', 'completed') }}"
                            class="inline-flex items-center gap-1 rounded-lg border border-success-200 bg-success-50 px-2.5 py-1 text-theme-xs font-semibold text-success-700 hover:bg-success-100 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-400 transition"
                            title="SPK sudah selesai & lunas (Buka Arsip)">
                            Lunas
                          </a>
                        @endif
                        <a href="{{ route('panel.spk.status', ['spk' => $spk, 'asal' => $asal]) }}"
                          class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-theme-xs font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700"
                          title="Buka halaman detail & ubah status pekerjaan">
                          <svg class="h-4 w-4 text-gray-500 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                          </svg>
                          Detail
                        </a>
                        @if ($spk->status_tagihan?->value !== StatusTagihan::Dibayar->value)
                          <button type="button"
                            @click="bukaStatusModal({{ $spk->id }}, '{{ $spk->status_spk?->label() ?? 'Draft' }}')"
                            class="inline-flex items-center gap-1 rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-theme-xs font-semibold text-amber-700 transition hover:bg-amber-100 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-400"
                            title="Ubah Status Progres Pekerjaan (Terbit/Selesai)">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                              <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                            </svg>
                            Ubah Status
                          </button>
                        @endif
                      @elseif ($mode === 'billing')
                        <a href="{{ route('panel.spk.billing', ['spk' => $spk, 'asal' => $asal]) }}"
                          class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-theme-xs font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700"
                          title="Buka halaman detail & ubah status tagihan">
                          <svg class="h-4 w-4 text-gray-500 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                          </svg>
                          Detail
                        </a>
                        <button type="button"
                          @click="bukaTagihanModal({{ $spk->id }}, '{{ $spk->status_tagihan?->label() ?? 'Belum Ditagihkan' }}', {{ $belum <= 0.01 ? 'true' : 'false' }}, '{{ Format::rupiah($belum) }}')"
                          class="inline-flex items-center gap-1 rounded-lg border border-brand-200 bg-brand-50 px-3 py-1.5 text-theme-xs font-semibold text-brand-700 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-400 transition"
                          title="Ubah Status Tagihan & Pembayaran">
                          <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                          </svg>
                          Ubah Tagihan
                        </button>
                      @else
                        <span class="inline-flex items-center gap-1 rounded-lg border border-success-200 bg-success-50 px-2.5 py-1 text-theme-xs font-semibold text-success-700 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-400">
                          Lunas
                        </span>
                        <a href="{{ route('panel.spk.show', ['spk' => $spk, 'asal' => $asal]) }}"
                          class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-theme-xs font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700"
                          title="Buka halaman detail SPK (arsip lunas)">
                          <svg class="h-4 w-4 text-gray-500 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                          </svg>
                          Detail
                        </a>
                      @endif
                    </div>
                  </td>
                @endif
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      {{-- Mobile Cards: 100% Nyaman di Layar Kecil (md:hidden) --}}
      <ul class="divide-y divide-gray-100 md:hidden dark:divide-gray-800">
        @foreach ($daftar as $spk)
          @php
            $sisa = $spk->sisaTenggatHari();
            $belum = $spk->sisaTagih();
          @endphp
          <li wire:key="mon-m-{{ $spk->id }}" class="px-4 py-3.5 space-y-2">
            <div class="flex items-start justify-between gap-2">
              <div class="min-w-0">
                <a href="{{ route('panel.spk.show', ['spk' => $spk, 'asal' => $asal]) }}"
                  class="angka font-bold text-theme-sm text-brand-600 dark:text-brand-400">
                  {{ $spk->nomorAsal() }}
                </a>
                @if ($spk->dikerjakan_oleh)
                  <span class="ms-1.5 inline-flex rounded px-1.5 py-0.5 text-theme-xs font-semibold {{ $badge($spk->dikerjakan_oleh?->warnaBadge()) }}">
                    {{ $spk->dikerjakan_oleh?->labelPendek() }}
                  </span>
                @endif
              </div>
              @if ($mode === 'status')
                <span class="inline-flex shrink-0 whitespace-nowrap rounded-md px-2 py-0.5 text-theme-sm font-semibold {{ $badge($spk->status_spk?->warnaBadge()) }}">
                  {{ $spk->status_spk?->label() ?? 'Draft' }}
                </span>
              @else
                <span class="inline-flex shrink-0 whitespace-nowrap rounded-md px-2 py-0.5 text-theme-sm font-semibold {{ $badge($spk->status_tagihan?->warnaBadge()) }}">
                  {{ $spk->status_tagihan?->labelPendek() ?? 'Belum ditagih' }}
                </span>
              @endif
            </div>

            <p class="text-theme-xs font-medium text-gray-800 dark:text-gray-200 line-clamp-2">
              {{ $spk->nama_pekerjaan }}
            </p>

            <div class="flex flex-wrap items-center justify-between text-theme-xs text-gray-500 dark:text-gray-400">
              <span class="font-semibold {{ $sisa < 0 ? 'text-error-600 dark:text-error-400' : ($sisa <= 14 ? 'text-warning-600 dark:text-warning-400' : '') }}">
                {{ $spk->tenggatEfektif()?->format('d/m/Y') }}
              </span>
            </div>

            <div class="flex items-center justify-between pt-2 border-t border-gray-100 dark:border-gray-800">
              @if ($mode === 'status')
                <span class="text-theme-xs text-gray-500 dark:text-gray-400">Status pekerjaan</span>
              @elseif ($mode === 'completed')
                <span class="inline-flex items-center gap-1 rounded-md bg-success-50 px-2 py-0.5 text-theme-xs font-semibold text-success-700 dark:bg-success-500/10 dark:text-success-400">
                  Lunas
                </span>
              @else
                <span class="angka font-bold text-theme-xs {{ $belum > 0.01 ? 'text-error-600 dark:text-error-400' : 'text-emerald-700 dark:text-emerald-400' }}">
                  Sisa: {{ Format::rupiah($belum) }}
                </span>
              @endif
              @if ($bolehUbah)
                <div class="inline-flex items-center gap-1.5">
                  @if ($mode === 'status')
                    <a href="{{ route('panel.spk.status', ['spk' => $spk, 'asal' => $asal]) }}"
                      class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1 text-theme-xs font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200"
                      title="Buka halaman detail status pekerjaan">
                      <svg class="h-3.5 w-3.5 text-gray-500 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                      </svg>
                      Detail
                    </a>
                    @if ($spk->status_tagihan?->value !== StatusTagihan::Dibayar->value)
                      <button type="button"
                        @click="bukaStatusModal({{ $spk->id }}, '{{ $spk->status_spk?->label() ?? 'Draft' }}')"
                        class="inline-flex items-center gap-1 rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-theme-xs font-semibold text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-400"
                        title="Ubah Status Progres Pekerjaan (Terbit/Selesai)">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                        </svg>
                        Ubah Status
                      </button>
                    @endif
                  @elseif ($mode === 'billing')
                    <a href="{{ route('panel.spk.billing', ['spk' => $spk, 'asal' => $asal]) }}"
                      class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1 text-theme-xs font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200"
                      title="Buka halaman detail status tagihan">
                      <svg class="h-3.5 w-3.5 text-gray-500 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                      </svg>
                      Detail
                    </a>
                    <button type="button"
                      @click="bukaTagihanModal({{ $spk->id }}, '{{ $spk->status_tagihan?->label() ?? 'Belum Ditagihkan' }}', {{ $belum <= 0.01 ? 'true' : 'false' }}, '{{ Format::rupiah($belum) }}')"
                      class="inline-flex items-center gap-1 rounded-lg border border-brand-200 bg-brand-50 px-2.5 py-1 text-theme-xs font-semibold text-brand-700 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-400"
                      title="Ubah Status Tagihan & Pembayaran">
                      <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                      </svg>
                      Ubah Tagihan
                    </button>
                  @else
                    <span class="inline-flex rounded-lg border border-success-200 bg-success-50 px-2 py-0.5 text-theme-xs font-semibold text-success-700">
                      Lunas
                    </span>
                    <a href="{{ route('panel.spk.show', ['spk' => $spk, 'asal' => $asal]) }}"
                      class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1 text-theme-xs font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200"
                      title="Buka halaman detail SPK (arsip lunas)">
                      <svg class="h-3.5 w-3.5 text-gray-500 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                      </svg>
                      Detail
                    </a>
                  @endif
                </div>
              @endif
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

  {{-- Modal Ubah Status (dirender di luar tabel agar tidak terpotong overflow) --}}
  <div x-show="statusModal" x-cloak x-transition.opacity
    class="fixed inset-0 z-50 bg-gray-900/60 flex items-center justify-center p-4" style="display: none;">
    <div x-show="statusModal" @click.outside="statusModal = false"
      x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 scale-95"
      x-transition:enter-end="opacity-100 scale-100"
      x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100 scale-100"
      x-transition:leave-end="opacity-0 scale-95"
      role="dialog" aria-modal="true" aria-label="Ubah Status Pekerjaan"
      class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-2xl dark:bg-gray-900 border border-gray-100 dark:border-gray-800">
      <h3 class="text-base font-semibold text-gray-900 dark:text-white">Ubah Status Pekerjaan</h3>
      <p class="mt-1 text-theme-sm text-gray-500 dark:text-gray-400">
        SPK <strong class="font-semibold text-gray-700 dark:text-gray-300" x-text="statusSpkLabel"></strong>, pilih status baru:
      </p>

      <div class="mt-4 space-y-2">
        @foreach ($opsiStatusCepat as $nilai => $label)
          <label wire:key="status-cepat-{{ $nilai }}" class="flex cursor-pointer items-center gap-3 rounded-xl border border-gray-200 px-4 py-3 transition hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800">
            <input type="radio" name="status_cepat" value="{{ $nilai }}"
              x-model="statusPilih" class="h-4 w-4 text-brand-600 focus:ring-brand-500">
            <span class="text-theme-sm font-medium text-gray-800 dark:text-gray-200">{{ $label }}</span>
          </label>
        @endforeach
      </div>

      <div class="mt-5 flex items-center justify-end gap-2.5">
        <button type="button" @click="statusModal = false"
          class="rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-theme-sm font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">
          Batal
        </button>
        <button type="button"
          @click="if (statusPilih) { const id = statusSpkId; statusModal = false; $wire.ubahStatusCepat(id, statusPilih); }"
          class="rounded-xl bg-brand-600 px-4 py-2.5 text-theme-sm font-semibold text-white shadow-theme-xs transition hover:bg-brand-700 focus:outline-hidden focus:ring-2 focus:ring-brand-500/20">
          Simpan Status
        </button>
      </div>
    </div>
  </div>

  {{-- Modal Ubah Tagihan (cepat, dari baris tabel) --}}
  <div x-show="tagihanModal" x-cloak x-transition.opacity
    class="fixed inset-0 z-50 bg-gray-900/60 flex items-center justify-center p-4" style="display: none;">
    <div x-show="tagihanModal" @click.outside="tagihanModal = false"
      x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 scale-95"
      x-transition:enter-end="opacity-100 scale-100"
      x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100 scale-100"
      x-transition:leave-end="opacity-0 scale-95"
      role="dialog" aria-modal="true" aria-label="Ubah Status Tagihan"
      class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-2xl dark:bg-gray-900 border border-gray-100 dark:border-gray-800">
      <h3 class="text-base font-semibold text-gray-900 dark:text-white">Ubah Status Tagihan</h3>
      <p class="mt-1 text-theme-sm text-gray-500 dark:text-gray-400">
        SPK <strong class="font-semibold text-gray-700 dark:text-gray-300" x-text="tagihanSpkLabel"></strong>, pilih status baru:
      </p>

      <div class="mt-4 space-y-2">
        @foreach ($opsiTagihanCepat as $nilai => $label)
          @php
            $isDibayar = $nilai === \App\Enums\StatusTagihan::Dibayar->value;
          @endphp
          <label wire:key="tagihan-cepat-{{ $nilai }}" class="flex cursor-pointer items-center gap-3 rounded-xl border px-4 py-3 transition {{ $isDibayar ? 'border-gray-200 dark:border-gray-700' : 'border-gray-200 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800' }}">
            <input type="radio" name="tagihan_cepat" value="{{ $nilai }}"
              x-model="tagihanPilih"
              class="h-4 w-4 text-brand-600 focus:ring-brand-500"
              {{ $isDibayar ? ':disabled="!tagihanSpkLunas"' : '' }}>
            <span class="text-theme-sm font-medium text-gray-800 dark:text-gray-200 {{ $isDibayar ? 'text-gray-400 dark:text-gray-500' : '' }}">{{ $label }}</span>
          </label>
        @endforeach
        <div x-show="!tagihanSpkLunas" x-cloak
          class="mt-3 rounded-lg border border-warning-200 bg-warning-50 px-3 py-2 text-theme-xs text-warning-800 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-300">
          <span class="font-semibold">Status "Dibayar" belum bisa dipilih.</span>
          <span class="block mt-0.5">Masih ada sisa piutang <strong x-text="tagihanSpkSisa"></strong>. Catat pembayarannya lebih dulu di menu Uang Masuk.</span>
        </div>
      </div>

      <div class="mt-5 flex items-center justify-end gap-2.5">
        <button type="button" @click="tagihanModal = false"
          class="rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-theme-sm font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">
          Batal
        </button>
        <button type="button"
          @click="if (tagihanPilih) { const id = tagihanSpkId; tagihanModal = false; $wire.ubahTagihanCepat(id, tagihanPilih); }"
          class="rounded-xl bg-brand-600 px-4 py-2.5 text-theme-sm font-semibold text-white shadow-theme-xs transition hover:bg-brand-700 focus:outline-hidden focus:ring-2 focus:ring-brand-500/20">
          Simpan Tagihan
        </button>
      </div>
    </div>
  </div>
</div>
