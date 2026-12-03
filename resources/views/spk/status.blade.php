{{--
  Form TERPISAH: hanya status PEKERJAAN.
  Data lain hanya tampil sebagai konteks supaya tidak salah ubah.
--}}
@php
  use App\Support\Format;

  $kelasKartu = 'overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs';
  $kelasKartuBody = 'space-y-5 p-5 sm:p-6';
  $kelasLabel = 'text-theme-xs text-gray-500 dark:text-gray-400';
  $kelasNilai = 'mt-0.5 text-theme-sm font-semibold text-gray-900 dark:text-white break-words';
  $kelasLabelField = 'mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300';
  $kelasInput = 'h-11 w-full min-w-0 rounded-[10px] border border-gray-300 bg-white py-2.5 ps-4 pe-4 text-sm font-normal text-gray-800 shadow-theme-xs outline-hidden transition-colors placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-gray-500 dark:focus:border-brand-500/40';
  $kelasError = 'mt-1.5 block text-theme-xs text-error-500 dark:text-error-400';
  $kelasIkon = 'flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300';
  $kelasJudul = 'text-lg font-semibold text-gray-800 dark:text-white/90';
  $kelasHeader = 'flex items-start gap-3 border-b border-gray-200 px-6 py-5 dark:border-gray-800';
  $kelasSubjudul = 'mt-1 text-sm text-gray-500 dark:text-gray-400';
@endphp

<x-layouts.app :judul="$judul" :keterangan="$keterangan" :kembali="$kembali ?? route('panel.spk.monitoring', 'status')">
  <div class="mx-auto max-w-3xl space-y-6">

    <section class="{{ $kelasKartu }}">
      <div class="{{ $kelasHeader }}">
        <span class="{{ $kelasIkon }}">
          <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z" />
          </svg>
        </span>
        <div>
          <h2 class="{{ $kelasJudul }}">Konteks SPK</h2>
          <p class="{{ $kelasSubjudul }}">
            Data ini hanya tampilan (buka List SPK untuk mengubah rincian pekerjaan).
          </p>
        </div>
      </div>

      <div class="{{ $kelasKartuBody }}">
        <dl class="grid gap-x-6 gap-y-5 lg:grid-cols-2">
          <div class="min-w-0">
            <dt class="{{ $kelasLabel }}">Nomor SPK</dt>
            <dd class="{{ $kelasNilai }} angka break-all">{{ $spk->nomorAsal() }}</dd>
          </div>
          <div class="min-w-0">
            <dt class="{{ $kelasLabel }}">Nilai SPK</dt>
            <dd class="{{ $kelasNilai }} angka">{{ Format::rupiah((float) $spk->nilai_spk) }}</dd>
          </div>
          <div class="min-w-0">
            <dt class="{{ $kelasLabel }}">Status Tagihan (sekarang)</dt>
            <dd class="{{ $kelasNilai }}">{{ $spk->status_tagihan?->label() ?? 'Belum Ditagihkan' }}</dd>
          </div>
          <div class="min-w-0">
            <dt class="{{ $kelasLabel }}">Tenggat</dt>
            <dd class="{{ $kelasNilai }}">{{ $spk->tanggal_akhir?->format('d/m/Y') ?? '—' }}</dd>
          </div>
        </dl>
      </div>
    </section>

    <form method="POST" action="{{ route('panel.spk.status.update', ['spk' => $spk, 'asal' => $asal]) }}"
      class="{{ $kelasKartu }}">
      @csrf
      @method('PUT')

      <div class="{{ $kelasHeader }}">
        <span class="{{ $kelasIkon }}">
          <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z" />
          </svg>
        </span>
        <div>
          <h2 class="{{ $kelasJudul }}">Status Pekerjaan</h2>
          <p class="{{ $kelasSubjudul }}">
            Tahapan berurutan: Draft, Terbit, Berjalan, Selesai, lalu Sudah Ditagihkan. Dibatalkan untuk SPK yang batal.
          </p>
        </div>
      </div>

      <div class="{{ $kelasKartuBody }}">
        <div x-data="{ status: '{{ old('status_spk', $spk->status_spk?->value ?? 'draft') }}' }">
          <label for="status_spk" class="{{ $kelasLabelField }}">
            Status Pekerjaan <span class="text-error-600 dark:text-error-400">*</span>
          </label>
          <select id="status_spk" name="status_spk" required x-model="status"
            class="{{ $kelasInput }}">
            @foreach ($opsiStatus as $nilai => $label)
              <option value="{{ $nilai }}" @selected(old('status_spk', $spk->status_spk?->value ?? 'draft') === $nilai)>
                {{ $label }}
              </option>
            @endforeach
          </select>
          <p class="mt-1.5 text-theme-xs text-gray-500 dark:text-gray-400">
            Ini status PROGRES PEKERJAAN, bukan status tagihan/pembayaran.
          </p>
          @error('status_spk')
            <p class="{{ $kelasError }}">{{ $message }}</p>
          @enderror

          {{-- Kolom Alasan jika Dibatalkan --}}
          <div x-show="status === 'dibatalkan'" x-cloak class="mt-4 rounded-xl border border-error-200 bg-error-50/50 p-4 dark:border-error-500/20 dark:bg-error-500/5">
            <label for="keterangan" class="mb-1.5 block text-theme-sm font-medium text-error-700 dark:text-error-400">
              Alasan Pembatalan SPK <span class="text-error-600 dark:text-error-400">*</span>
            </label>
            <textarea id="keterangan" name="keterangan" rows="3" :required="status === 'dibatalkan'"
              placeholder="Contoh: Pekerjaan dialihkan / dibatalkan oleh pihak PLN Batam karena perubahan trase"
              class="w-full rounded-lg border border-error-300 bg-white p-3 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-error-500 focus:outline-hidden focus:ring-2 focus:ring-error-500/20 dark:border-error-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">{{ old('keterangan', $spk->keterangan) }}</textarea>
            <p class="mt-1 text-theme-xs text-error-500 dark:text-error-400">
              Wajib diisi agar alasan pembatalan tercatat resmi pada arsip pengawasan.
            </p>
            @error('keterangan')
              <p class="{{ $kelasError }} font-semibold">{{ $message }}</p>
            @enderror
          </div>
        </div>

        <div class="flex items-center justify-end border-t border-gray-100 pt-4 dark:border-gray-800">
          <button type="submit"
            class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-600 px-5 text-sm font-semibold text-white transition-colors hover:bg-brand-700 focus:outline-hidden focus:ring-2 focus:ring-brand-500/20">
            Simpan Status
          </button>
        </div>
      </div>
    </form>
  </div>
</x-layouts.app>
