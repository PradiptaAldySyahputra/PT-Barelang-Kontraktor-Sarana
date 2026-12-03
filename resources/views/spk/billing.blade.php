{{--
  Form TERPISAH: hanya status TAGIHAN.

  Aturan: "Dibayar" hanya boleh kalau piutang sudah 0 - divalidasi di
  controller, bukan hanya di tampilan.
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

<x-layouts.app :judul="$judul" :keterangan="$keterangan" :kembali="$kembali ?? route('panel.spk.monitoring', 'billing')">
  <div class="mx-auto max-w-3xl space-y-6">

    <section class="{{ $kelasKartu }}">
      <div class="{{ $kelasHeader }}">
        <span class="{{ $kelasIkon }}">
          <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6H2.25m0 0v8.25m0 0a60.073 60.073 0 0 0 15.797 2.101c.727.198 1.453-.342 1.453-1.096V6.75A.75.75 0 0 0 18.75 6H18m-1.5-1.5H3.75" />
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
            <dd class="{{ $kelasNilai }} angka text-emerald-700 dark:text-emerald-400">{{ Format::rupiah((float) $spk->nilai_spk) }}</dd>
          </div>
          <div class="min-w-0">
            <dt class="{{ $kelasLabel }}">Status Pekerjaan (sekarang)</dt>
            <dd class="{{ $kelasNilai }}">{{ $spk->status_spk?->label() ?? '—' }}</dd>
          </div>
          <div class="min-w-0">
            <dt class="{{ $kelasLabel }}">Sudah Diterima</dt>
            <dd class="{{ $kelasNilai }} angka text-emerald-700 dark:text-emerald-400">{{ Format::rupiah($spk->totalPenerimaan()) }}</dd>
          </div>
        </dl>
      </div>
    </section>

    <form method="POST" action="{{ route('panel.spk.billing.update', ['spk' => $spk, 'asal' => $asal]) }}"
      class="{{ $kelasKartu }}">
      @csrf
      @method('PUT')

      <div class="{{ $kelasHeader }}">
        <span class="{{ $kelasIkon }}">
          <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6H2.25m0 0v8.25m0 0a60.073 60.073 0 0 0 15.797 2.101c.727.198 1.453-.342 1.453-1.096V6.75A.75.75 0 0 0 18.75 6H18m-1.5-1.5H3.75" />
          </svg>
        </span>
        <div>
          <h2 class="{{ $kelasJudul }}">Status Tagihan</h2>
          <p class="{{ $kelasSubjudul }}">
            Tahapan penagihan sampai pembayaran diterima. Bisa diubah kembali kalau ada salah input.
          </p>
        </div>
      </div>

      <div class="{{ $kelasKartuBody }}">
        <div>
          <label for="status_tagihan" class="{{ $kelasLabelField }}">
            Status Tagihan <span class="text-error-600 dark:text-error-400">*</span>
          </label>
          <select id="status_tagihan" name="status_tagihan" required
            class="{{ $kelasInput }}">
            @foreach ($opsiStatus as $nilai => $label)
              <option value="{{ $nilai }}" @selected(old('status_tagihan', $spk->status_tagihan?->value ?? 'belum_ditagihkan') === $nilai)>
                {{ $label }}
              </option>
            @endforeach
          </select>
          <p class="mt-1.5 text-theme-xs text-gray-500 dark:text-gray-400">
            Kalau diubah ke "Dibayar", SPK pindah ke menu Tagihan Selesai SPK.
          </p>
          @error('status_tagihan')
            <p class="{{ $kelasError }}">{{ $message }}</p>
          @enderror
        </div>

        <div class="flex items-center justify-end border-t border-gray-100 pt-4 dark:border-gray-800">
          <button type="submit"
            class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-600 px-5 text-sm font-semibold text-white transition-colors hover:bg-brand-700 focus:outline-hidden focus:ring-2 focus:ring-brand-500/20">
            Simpan Tahapan Tagihan
          </button>
        </div>
      </div>
    </form>
  </div>
</x-layouts.app>
