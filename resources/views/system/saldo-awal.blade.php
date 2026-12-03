{{--
  Saldo Awal / Penyesuaian Kas & Bank (/panel/saldo-awal).
  Menyetel nominal dasar per akun (kas/bank) untuk aplikasi baru atau
  rekonsiliasi selisih saldo aplikasi vs saldo real.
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

    <form method="POST" action="{{ route('panel.saldo-awal.simpan') }}" class="space-y-4">
      @csrf

      <section class="{{ $kelasKartu }}">
        <div class="border-b border-gray-100 px-5 py-4 dark:border-gray-800">
          <h2 class="text-theme-sm font-semibold text-gray-900 dark:text-white">Atur Saldo Kas &amp; Bank</h2>
          <p class="mt-1 text-theme-xs text-gray-500 dark:text-gray-400">
            Saldo berjalan = saldo awal + pemasukan − pengeluaran <strong>setelah</strong> tanggal acuan.
            Transaksi pada/tanggal acuan dianggap sudah termasuk saldo awal (tidak dihitung ulang).
          </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 p-5">
          @foreach ($saldo as $kunci => $data)
            <div class="rounded-2xl border border-gray-200 p-5 dark:border-gray-800">
              <div class="flex items-center justify-between">
                <h3 class="text-theme-sm font-semibold text-gray-900 dark:text-white">{{ $data['label'] }}</h3>
                <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-theme-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                  Saldo berjalan:
                  <strong class="angka font-bold {{ $data['saldo_berjalan'] < 0 ? 'text-error-600 dark:text-error-400' : 'text-gray-900 dark:text-white' }}">
                    {{ App\Support\Format::rupiah($data['saldo_berjalan']) }}
                  </strong>
                </span>
              </div>

              <label class="mt-4 block text-theme-xs font-medium text-gray-500 dark:text-gray-400" for="saldo-{{ $kunci }}">
                Nominal saldo awal
              </label>
              <input id="saldo-{{ $kunci }}" type="number" step="0.01" name="{{ $kunci }}"
                value="{{ old($kunci, $data['nominal']) }}" required
                class="mt-1.5 w-full rounded-[10px] border border-gray-300 px-3.5 py-2.5 text-sm text-gray-800 outline-none transition focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200" />

              <label class="mt-4 block text-theme-xs font-medium text-gray-500 dark:text-gray-400" for="tgl-{{ $kunci }}">
                Tanggal acuan (opsional)
              </label>
              <input id="tgl-{{ $kunci }}" type="date" name="tanggal_{{ $kunci }}"
                value="{{ old('tanggal_'.$kunci, $data['tanggal']) }}"
                class="mt-1.5 w-full rounded-[10px] border border-gray-300 px-3.5 py-2.5 text-sm text-gray-800 outline-none transition focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200" />
              <p class="mt-1.5 text-theme-xs text-gray-400 dark:text-gray-500">
                Transaksi pada/ sebelum tanggal ini sudah termasuk saldo awal.
              </p>

              <label class="mt-4 block text-theme-xs font-medium text-gray-500 dark:text-gray-400" for="ket-{{ $kunci }}">
                Keterangan (opsional)
              </label>
              <input id="ket-{{ $kunci }}" type="text" maxlength="255" name="keterangan_{{ $kunci }}"
                value="{{ old('keterangan_'.$kunci, $data['keterangan']) }}"
                class="mt-1.5 w-full rounded-[10px] border border-gray-300 px-3.5 py-2.5 text-sm text-gray-800 outline-none transition focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200" />
            </div>
          @endforeach
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-gray-100 px-5 py-4 dark:border-gray-800">
          <button type="submit"
            class="inline-flex items-center gap-1.5 rounded-xl bg-brand-600 px-4 py-2 text-theme-xs font-semibold text-white shadow-xs hover:bg-brand-700 transition">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            <span>Simpan Saldo Awal</span>
          </button>
        </div>
      </section>
    </form>
  </div>
</x-layouts.app>
