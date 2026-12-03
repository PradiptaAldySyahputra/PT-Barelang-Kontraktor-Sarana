{{--
  Impor SPK dari File Excel (/panel/spk/impor).
  Langkah 1: unggah .xlsx → analisis → pratinjau.
  Langkah 2: konfirmasi → simpan (tolak duplikat, TANPA-SPK ikut masuk).
--}}
@php
  $kelasKartu = 'overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs';
@endphp

<x-layouts.app :judul="$judul" :keterangan="$keterangan">
  <div class="space-y-4">

    @if (session('sukses'))
      <div class="rounded-2xl border border-success-200 bg-success-50/80 p-4 dark:border-success-500/20 dark:bg-success-500/10 flex items-center gap-3 shadow-xs">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-success-100 text-success-700 dark:bg-success-500/20 dark:text-success-300">
          <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
          </svg>
        </span>
        <p class="text-theme-sm font-medium text-success-800 dark:text-success-200">{{ session('sukses') }}</p>
      </div>
    @endif

    @if ($alert = session('impor_alert'))
      @if ($alert['jenis'] === 'peringatan')
        <div class="rounded-2xl border border-warning-200 bg-warning-50/80 p-4 dark:border-warning-500/20 dark:bg-warning-500/10 flex items-center gap-3 shadow-xs">
          <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-warning-100 text-warning-700 dark:bg-warning-500/20 dark:text-warning-300">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86l-8.13 14.04c-.79 1.37.18 3.1 1.86 3.1h16.04c1.68 0 2.65-1.73 1.86-3.1L13.71 3.86c-.79-1.37-2.93-1.37-3.72 0z" />
            </svg>
          </span>
          <p class="text-theme-sm font-medium text-warning-800 dark:text-warning-200">{{ $alert['pesan'] }}</p>
        </div>
      @else
        <div class="rounded-2xl border border-brand-200 bg-brand-50/80 p-4 dark:border-brand-500/20 dark:bg-brand-500/10 flex items-center gap-3 shadow-xs">
          <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-100 text-brand-700 dark:bg-brand-500/20 dark:text-brand-300">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
          </span>
          <p class="text-theme-sm font-medium text-brand-800 dark:text-brand-200">{{ $alert['pesan'] }}</p>
        </div>
      @endif
    @endif

    <section class="{{ $kelasKartu }}">
      <div class="border-b border-gray-100 px-5 py-4 dark:border-gray-800">
        <h2 class="text-theme-sm font-semibold text-gray-900 dark:text-white">Unggah Berkas Excel</h2>
        <p class="mt-1 text-theme-xs text-gray-500 dark:text-gray-400">
          Format kolom: <code class="font-mono">Tanggal SPK | No SPK | Nama Pekerjaan | Lokasi | Nilai</code>.
          SPK tanpa nomor tetap bisa masuk (diberi <code class="font-mono">TANPA-SPK-N</code>).
        </p>
      </div>

      <form method="POST" action="{{ route('panel.spk.impor.analisis') }}" enctype="multipart/form-data" class="p-5">
        @csrf
        <label class="block text-theme-xs font-medium text-gray-500 dark:text-gray-400" for="berkas">Berkas (.xlsx / .xls)</label>
        <input id="berkas" type="file" name="berkas" accept=".xlsx,.xls" required
          class="mt-1.5 block w-full text-sm text-gray-500 file:mr-3 file:rounded-xl file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-theme-xs file:font-semibold file:text-brand-700 hover:file:bg-brand-100 dark:text-gray-400 dark:file:bg-brand-500/10 dark:file:text-brand-300" />
        @error('berkas')
          <p class="mt-1.5 text-theme-xs text-error-600 dark:text-error-400">{{ $message }}</p>
        @enderror

        <div class="mt-4 flex items-center justify-end gap-3">
          <button type="submit"
            class="inline-flex items-center gap-1.5 rounded-xl bg-brand-600 px-4 py-2 text-theme-xs font-semibold text-white shadow-xs hover:bg-brand-700 transition">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
            </svg>
            <span>Baca Berkas</span>
          </button>
        </div>
      </form>
    </section>

    @if ($pratinjau)
      @php
        $jmlBerNomor = count($pratinjau['bernomor']);
        $jmlTanpa = count($pratinjau['tanpa_nomor']);
        $jmlDitolak = $pratinjau['ditolak'];
      @endphp
      <section class="{{ $kelasKartu }}">
        <div class="border-b border-gray-100 px-5 py-4 dark:border-gray-800">
          <h2 class="text-theme-sm font-semibold text-gray-900 dark:text-white">Pratinjau Impor</h2>
        </div>

        <div class="divide-y divide-gray-100 px-5 py-2 dark:divide-gray-800">
          <div class="flex items-center justify-between py-2.5">
            <span class="text-theme-sm text-gray-600 dark:text-gray-300">SPK dengan nomor yang akan ditambahkan</span>
            <span class="font-semibold text-gray-900 dark:text-white angka">{{ $jmlBerNomor }}</span>
          </div>
          <div class="flex items-center justify-between py-2.5">
            <span class="text-theme-sm text-gray-600 dark:text-gray-300">Tanpa nomor (TANPA-SPK) yang akan ditambahkan</span>
            <span class="font-semibold text-gray-900 dark:text-white angka">{{ $jmlTanpa }}</span>
          </div>
          <div class="flex items-center justify-between py-2.5">
            <span class="text-theme-sm text-gray-600 dark:text-gray-300">Ditolak (duplikat / tidak valid)</span>
            <span class="font-semibold text-gray-900 dark:text-white angka">{{ $jmlDitolak }}</span>
          </div>
        </div>

        <div class="border-t border-gray-100 px-5 py-4 dark:border-gray-800">
          <form method="POST" action="{{ route('panel.spk.impor.simpan') }}">
            @csrf
            <p class="mb-3 text-theme-xs text-gray-500 dark:text-gray-400">
              Total akan dimasukkan: {{ $jmlBerNomor + $jmlTanpa }} SPK.
            </p>
            <div class="flex items-center justify-end gap-3">
              <a href="{{ route('panel.spk.impor') }}" class="rounded-xl px-4 py-2 text-theme-xs font-semibold text-gray-600 transition hover:text-gray-800 dark:text-gray-300 dark:hover:text-white">Batal</a>
              <button type="submit"
                class="inline-flex items-center gap-1.5 rounded-xl bg-brand-600 px-4 py-2 text-theme-xs font-semibold text-white shadow-xs hover:bg-brand-700 transition">
                <span>Konfirmasi Impor</span>
              </button>
            </div>
          </form>
        </div>
      </section>
    @endif
  </div>
</x-layouts.app>
