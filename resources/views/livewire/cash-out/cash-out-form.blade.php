@php
  use App\Support\Nota;
  use App\Support\Format;

  $kelasInput = 'h-11 w-full min-w-0 rounded-[10px] border border-gray-300 bg-white py-2.5 ps-4 pe-4 text-sm font-normal text-gray-800 shadow-theme-xs outline-hidden transition-colors placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-gray-500 dark:focus:border-brand-500/40';
  $kelasLabel = 'mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300';
  $kelasError = 'mt-1.5 block text-theme-xs text-error-500 dark:text-error-400';
  $kelasKartu = 'overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs';
  // Kartu baris butuh overflow-visible agar dropdown pencarian SPK bisa menyembul keluar
  // (overflow-hidden memotong popover sehingga opsi tak bisa dipilih).
  $kelasKartuSpk = 'overflow-visible rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs';
  // Alert sukses/gagal sengaja TIDAK dirender di sini: layout induk sudah menampilkannya sekali.
@endphp

<div class="space-y-4">

  @error('baris')
    <div class="rounded-lg border border-error-100 bg-error-50 px-4 py-3 text-theme-sm text-error-700 dark:border-error-600/30 dark:bg-error-600/10 dark:text-error-500">
      {{ $message }}
    </div>
  @enderror

  @if ($peringatanSaldoKas)
    <div class="rounded-xl border border-warning-200 bg-warning-50/80 p-4 dark:border-warning-500/20 dark:bg-warning-500/10 shadow-theme-xs">
      <div class="flex items-start gap-3">
        <svg class="w-5 h-5 text-warning-700 dark:text-warning-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
        </svg>
        <div class="text-theme-xs text-warning-800 dark:text-warning-200">
          <span class="font-bold">Pengingat Saldo Kas:</span> Total rencana pengeluaran kas (<span class="font-semibold text-warning-900 dark:text-white">{{ \App\Support\Format::rupiah($totalPengeluaranKas) }}</span>) saat ini melebihi estimasi saldo kas di tangan (<span class="font-semibold text-warning-900 dark:text-white">{{ \App\Support\Format::rupiah($saldoKasSaatIni) }}</span>). Transaksi tetap dapat disimpan sesuai pencatatan fisik faktur.
        </div>
      </div>
    </div>
  @endif

  @foreach ($baris as $kunci => $r)
    <section class="{{ $kelasKartuSpk }} p-5 sm:p-6" wire:key="baris-{{ $kunci }}">

      <div class="flex items-center justify-between gap-3">
        <h2 class="text-theme-sm font-semibold text-gray-900 dark:text-white">
          Pengeluaran {{ $loop->iteration }}
        </h2>

        @if ($recordId === null && count($baris) > 1)
          <button type="button" wire:click="hapusBaris('{{ $kunci }}')"
            class="text-theme-xs font-medium text-error-600 dark:text-error-400 hover:underline dark:text-error-500">
            Hapus baris
          </button>
        @endif
      </div>

      <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div>
          <label for="tgl-{{ $kunci }}" class="{{ $kelasLabel }}">Tanggal</label>
          <input id="tgl-{{ $kunci }}" type="date" max="{{ now()->format('Y-m-d') }}"
            wire:model="baris.{{ $kunci }}.tanggal" class="mt-1 {{ $kelasInput }}">
          @error("baris.$kunci.tanggal")
            <p class="{{ $kelasError }}">{{ $message }}</p>
          @enderror
        </div>

        <div>
          <label for="jml-{{ $kunci }}" class="{{ $kelasLabel }}">Jumlah (Rp)</label>
          <input id="jml-{{ $kunci }}" type="text" inputmode="numeric" placeholder="0" autocomplete="off"
            wire:model="baris.{{ $kunci }}.jumlah"
            x-init="$el.value = ($el.value || '').replace(/\D+/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.')"
            x-on:input="$el.value = $el.value.replace(/\D+/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.')"
            class="mt-1 {{ $kelasInput }} angka">
          @error("baris.$kunci.jumlah")
            <p class="{{ $kelasError }}">{{ $message }}</p>
          @enderror
        </div>

        <div>
          <label for="akun-{{ $kunci }}" class="{{ $kelasLabel }}">Kas/Bank</label>
          <select id="akun-{{ $kunci }}" wire:model="baris.{{ $kunci }}.akun" class="mt-1 {{ $kelasInput }}">
            @foreach ($opsiAkun as $nilai => $label)
              <option value="{{ $nilai }}">{{ $label }}</option>
            @endforeach
          </select>
          @error("baris.$kunci.akun")
            <p class="{{ $kelasError }}">{{ $message }}</p>
          @enderror
        </div>

        <div>
          <label for="kat-{{ $kunci }}" class="{{ $kelasLabel }}">Kategori</label>
          <select id="kat-{{ $kunci }}" wire:model="baris.{{ $kunci }}.kategori" class="mt-1 {{ $kelasInput }}">
            <option value="">- Pilih -</option>
            @foreach ($opsiKategori as $nilai => $label)
              <option value="{{ $nilai }}">{{ $label }}</option>
            @endforeach
          </select>
          @error("baris.$kunci.kategori")
            <p class="{{ $kelasError }}">{{ $message }}</p>
          @enderror
        </div>

        <div>
          <label for="det-{{ $kunci }}" class="{{ $kelasLabel }}">Detail Kategori</label>
          <input id="det-{{ $kunci }}" type="text" maxlength="255"
            wire:model="baris.{{ $kunci }}.detail_kategori" class="mt-1 {{ $kelasInput }}"
            placeholder="mis. kabel NYY 2x4">
          @error("baris.$kunci.detail_kategori")
            <p class="{{ $kelasError }}">{{ $message }}</p>
          @enderror
        </div>

        <div>
          <label for="penerima-{{ $kunci }}" class="{{ $kelasLabel }}">Penerima</label>
          <input id="penerima-{{ $kunci }}" type="text" maxlength="255"
            wire:model="baris.{{ $kunci }}.penerima" class="mt-1 {{ $kelasInput }}">
          @error("baris.$kunci.penerima")
            <p class="{{ $kelasError }}">{{ $message }}</p>
          @enderror
        </div>

        <div class="lg:col-span-2">
          @php
            $spkTerpilih = !empty($r['spk_id']) ? ($daftarSpkModel[$r['spk_id']] ?? null) : null;
          @endphp
          <label for="spk-{{ $kunci }}" class="{{ $kelasLabel }}">
            <span>SPK (opsional)</span>
            @if ($spkTerpilih)
              <span class="text-theme-sm font-normal text-brand-600 dark:text-brand-400 ml-1">
                [Nilai: {{ Format::rupiah($spkTerpilih->nilai_spk) }} &middot; Realisasi Biaya: {{ Format::rupiah($spkTerpilih->total_pengeluaran ?? 0) }}]
              </span>
            @endif
          </label>
          <div class="mt-1">
            <x-form.spk-select
              :options="$daftarSpk"
              :selected="$r['spk_id'] ?? null"
              wireModel="baris.{{ $kunci }}.spk_id"
              placeholder="Pilih atau cari SPK..."
            />
          </div>
          @error("baris.$kunci.spk_id")
            <p class="{{ $kelasError }}">{{ $message }}</p>
          @enderror
        </div>

        <div class="sm:col-span-2 lg:col-span-4">
          <label for="ket-{{ $kunci }}" class="{{ $kelasLabel }}">Keterangan</label>
          <input id="ket-{{ $kunci }}" type="text" maxlength="255"
            wire:model="baris.{{ $kunci }}.keterangan" class="mt-1 {{ $kelasInput }}">
          @error("baris.$kunci.keterangan")
            <p class="{{ $kelasError }}">{{ $message }}</p>
          @enderror
        </div>
      </div>

      {{-- Berkas bukti baris ini --}}
      <div class="mt-4 border-t border-gray-100 pt-3 dark:border-gray-800">
        <p class="{{ $kelasLabel }}">Bukti / Nota</p>

        @if (($r['bukti'] ?? []) !== [])
          <div class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-3">
            @foreach ($r['bukti'] as $path)
              @php
                $namaBerkas = basename($path);
                $ekstensi = strtolower(pathinfo($namaBerkas, PATHINFO_EXTENSION));
                $gambar = in_array($ekstensi, ['jpg', 'jpeg', 'png', 'webp'], true);
              @endphp
              <div class="relative flex flex-col overflow-hidden rounded-xl border border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-950/40">
                <a href="{{ Nota::url($path) }}" target="_blank" rel="noopener" class="flex min-h-20 items-center justify-center p-2">
                  @if ($gambar)
                    <img src="{{ Nota::url($path) }}" alt="{{ $namaBerkas }}"
                      class="max-h-20 w-full rounded-md object-contain">
                  @else
                    <div class="flex flex-col items-center gap-1 py-2 text-gray-400">
                      <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                      </svg>
                      <span class="text-[10px] uppercase tracking-wide">PDF</span>
                    </div>
                  @endif
                </a>
                <div class="flex items-center justify-between gap-1 border-t border-gray-200 bg-white px-2 py-1.5 dark:border-gray-700 dark:bg-gray-900">
                  <a href="{{ Nota::url($path) }}" target="_blank" rel="noopener"
                    class="truncate text-theme-xs font-medium text-gray-700 hover:text-brand-600 hover:underline dark:text-gray-300 dark:hover:text-brand-400">
                    {{ $namaBerkas }}
                  </a>
                  <button type="button"
                    @click="window.dispatchEvent(new CustomEvent('bks-confirm', { detail: { title: 'Hapus Berkas', message: 'Hapus berkas nota ini? Berkas ini akan dilepas dari transaksi.', confirmText: 'Ya, Hapus', isDanger: true, onConfirm: () => $wire.hapusBukti(@js($kunci), @js($path)) } }))"
                    class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md text-gray-400 transition hover:bg-error-50 hover:text-error-600 dark:hover:bg-error-500/10"
                    title="Hapus berkas">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                  </button>
                </div>
              </div>
            @endforeach
          </div>
        @endif

        <div class="mt-2 flex flex-wrap items-center gap-2">
          <input type="file" multiple wire:model="unggahan.{{ $kunci }}"
            accept="application/pdf,image/jpeg,image/png,image/webp"
            class="block w-full max-w-md rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-theme-xs text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-1 file:text-theme-xs file:font-medium dark:border-gray-700 dark:bg-gray-950 dark:text-gray-200 dark:file:bg-white/10">

          <button type="button" wire:click="isiOcr('{{ $kunci }}')" wire:loading.attr="disabled"
            class="inline-flex h-8 items-center rounded-lg border border-gray-300 px-3 text-theme-xs font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-white/5">
            <span wire:loading.remove wire:target="isiOcr('{{ $kunci }}')">Isi dari OCR</span>
            <span wire:loading wire:target="isiOcr('{{ $kunci }}')">Membaca…</span>
          </button>
        </div>

        <div wire:loading wire:target="unggahan.{{ $kunci }}" class="mt-1 text-theme-xs text-gray-500">
          Mengunggah…
        </div>

        @error("unggahan.$kunci.*")
          <p class="{{ $kelasError }}">{{ $message }}</p>
        @enderror

        @if (filled($pesanOcr[$kunci] ?? ''))
          <p class="mt-1 text-theme-xs text-gray-600 dark:text-gray-400">{{ $pesanOcr[$kunci] }}</p>
        @endif
      </div>
    </section>
  @endforeach

  <div class="flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-center gap-2">
      @if ($recordId === null && count($baris) < $maksBaris)
        <button type="button" wire:click="tambahBaris"
          class="inline-flex h-11 items-center gap-1.5 rounded-lg border border-gray-300 px-4 text-theme-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-hidden focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-white/5">
          <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
          </svg>
          Tambah Baris
        </button>
      @endif
      <span class="text-theme-xs text-gray-500 dark:text-gray-400">{{ count($baris) }} baris</span>
    </div>

    <div class="flex items-center gap-2.5">
      <button type="button" wire:click="simpan" wire:loading.attr="disabled" wire:target="simpan"
        class="inline-flex h-11 items-center rounded-lg bg-brand-600 px-5 text-theme-sm font-semibold text-white shadow-theme-xs hover:bg-brand-700 focus:outline-hidden focus:ring-2 focus:ring-brand-500/20 disabled:opacity-60">
        <span wire:loading.remove wire:target="simpan">
          {{ $recordId === null ? 'Simpan Pengeluaran' : 'Simpan Perubahan' }}
        </span>
        <span wire:loading wire:target="simpan">Menyimpan…</span>
      </button>
    </div>
  </div>
</div>