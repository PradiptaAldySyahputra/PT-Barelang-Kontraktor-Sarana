{{--
  Form Catat / Ubah Uang Masuk.

  Mode "Berdasarkan SPK" mengisi nomor & nama pekerjaan otomatis dari SPK
  (server-side, bukan dari isian bebas) supaya laporan tidak terpecah.
--}}
@php
  use App\Support\Nota;

  $modeUbah = $uangMasuk !== null;
  $aksi = $modeUbah ? route('panel.cash-in.update', $uangMasuk) : route('panel.cash-in.store');
  $modeAwal = old('mode', $modeUbah ? ($uangMasuk->spk_id ? 'spk' : 'manual') : ($spkTerpilih ? 'spk' : 'spk'));
  $buktiLama = $modeUbah ? ($uangMasuk->bukti ?? []) : [];

  $kelasInput = 'h-11 w-full min-w-0 rounded-[10px] border border-gray-300 bg-white py-2.5 ps-4 pe-4 text-sm font-normal text-gray-800 shadow-theme-xs outline-hidden transition-colors placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-gray-500 dark:focus:border-brand-500/40';
  $kelasLabel = 'mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300';
  $kelasError = 'mt-1.5 block text-theme-xs text-error-500 dark:text-error-400';
  $kelasKartu = 'overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs';
  // Kartu Mode SPK butuh overflow-visible agar dropdown pencarian SPK bisa menyembul keluar
  // (kartu overflow-hidden memotong popover sehingga opsi tak bisa dipilih).
  $kelasKartuSpk = 'overflow-visible rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs';
  $kelasKartuBody = 'space-y-5 p-5 sm:p-6';
  $kelasIkon = 'flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300';
  $kelasJudul = 'text-lg font-semibold text-gray-800 dark:text-white/90';
  $kelasHeader = 'flex items-start gap-3 border-b border-gray-200 px-6 py-5 dark:border-gray-800';
  $kelasSubjudul = 'mt-1 text-sm text-gray-500 dark:text-gray-400';

  $labelLapangan = [
    'akun' => 'Kas/Bank',
    'spk_id' => 'SPK',
    'nomor_spk' => 'Nomor Referensi',
    'nama_pekerjaan' => 'Keterangan Pekerjaan / Sumber',
    'tanggal' => 'Tanggal Masuk',
    'jumlah' => 'Jumlah',
    'mitra_id' => 'Mitra / Pengirim',
    'keterangan' => 'Keterangan',
    'bukti' => 'Bukti',
  ];
  $lapanganError = collect($errors->keys())
    ->filter(fn (string $k): bool => isset($labelLapangan[$k]))
    ->map(fn (string $k): string => $labelLapangan[$k])
    ->unique()->values()->all();
@endphp

<x-layouts.app :judul="$judul" :keterangan="$keterangan" :kembali="$kembali ?? route('panel.cash-in.index')">
  <form method="POST" action="{{ $aksi }}" enctype="multipart/form-data" class="mx-auto max-w-5xl space-y-6"
    x-data="{ mode: '{{ $modeAwal }}' }">
    @csrf
    @if ($modeUbah)
      @method('PUT')
    @endif

    @if ($errors->any())
      <div class="rounded-xl border border-error-200 bg-error-50 px-4 py-3 dark:border-error-600/30 dark:bg-error-600/10" role="alert">
        <div class="flex items-start gap-2.5">
          <svg class="mt-0.5 h-5 w-5 shrink-0 text-error-600 dark:text-error-400" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
          </svg>
          <div class="text-theme-sm text-error-700 dark:text-error-500">
            <p class="font-semibold">Ada isian yang perlu diperbaiki.</p>
            @if ($lapanganError !== [])
              <p class="mt-1 text-theme-xs text-error-600 dark:text-error-400">
                Periksa: {{ implode(', ', $lapanganError) }}.
              </p>
            @else
              <p class="mt-1 text-theme-xs text-error-600 dark:text-error-400">
                Periksa tanda merah pada isian di bawah.
              </p>
            @endif
          </div>
        </div>
      </div>
    @endif

    <section class="{{ $kelasKartu }}">
      <div class="{{ $kelasHeader }}">
        <span class="{{ $kelasIkon }}">
          <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6H2.25m0 0v8.25m0 0a60.073 60.073 0 0 0 15.797 2.101c.727.198 1.453-.342 1.453-1.096V6.75A.75.75 0 0 0 18.75 6H18m-1.5-1.5H3.75" />
          </svg>
        </span>
        <div>
          <h2 class="{{ $kelasJudul }}">Sumber Penerimaan</h2>
          <p class="{{ $kelasSubjudul }}">
            Pilih "Berdasarkan SPK" jika uang masuk dari penagihan SPK. Pilih "Manual" untuk penerimaan di luar SPK (mis. penjualan sisa material).
          </p>
        </div>
      </div>

      <div class="{{ $kelasKartuBody }}">
        <fieldset>
          <legend class="sr-only">Mode input</legend>
          <div class="flex flex-wrap gap-4">
            <label class="inline-flex cursor-pointer items-center gap-2">
              <input type="radio" name="mode" value="spk" x-model="mode" required
                class="h-4 w-4 border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-700">
              <span class="text-theme-sm text-gray-700 dark:text-gray-200">Berdasarkan SPK</span>
            </label>
            <label class="inline-flex cursor-pointer items-center gap-2">
              <input type="radio" name="mode" value="manual" x-model="mode" required
                class="h-4 w-4 border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-700">
              <span class="text-theme-sm text-gray-700 dark:text-gray-200">Manual / Luar SPK</span>
            </label>
          </div>
          @error('mode')
            <p class="{{ $kelasError }}">{{ $message }}</p>
          @enderror
        </fieldset>

        <div>
          <label for="akun" class="{{ $kelasLabel }}">Kas/Bank <span class="text-error-600 dark:text-error-400">*</span></label>
          <select id="akun" name="akun" required class="{{ $kelasInput }}">
            @foreach ($opsiAkun as $nilai => $label)
              <option value="{{ $nilai }}" @selected(old('akun', $uangMasuk?->akun?->value ?? request('akun', 'kas')) === $nilai)>
                {{ $label }}
              </option>
            @endforeach
          </select>
          @error('akun')
            <p class="{{ $kelasError }}">{{ $message }}</p>
          @enderror
        </div>
      </div>
    </section>

    {{-- Mode SPK --}}
    <section class="{{ $kelasKartuSpk }}" x-show="mode === 'spk'" x-cloak>
      <div class="{{ $kelasHeader }}">
        <span class="{{ $kelasIkon }}">
          <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
          </svg>
        </span>
        <div>
          <h2 class="{{ $kelasJudul }}">Data SPK</h2>
          <p class="{{ $kelasSubjudul }}">
            Nomor SPK &amp; nama pekerjaan terisi otomatis dari SPK yang dipilih.
          </p>
        </div>
      </div>

      <div class="{{ $kelasKartuBody }}">
        <div>
          <label for="spk_id" class="{{ $kelasLabel }}">Pilih SPK <span class="text-error-600 dark:text-error-400">*</span></label>
          <div class="mt-1.5">
            <x-form.spk-select
              name="spk_id"
              :options="$daftarSpk"
              :selected="old('spk_id', $uangMasuk?->spk_id ?? $spkTerpilih?->id)"
              placeholder="Pilih atau cari SPK..."
            />
          </div>
          @error('spk_id')
            <p class="{{ $kelasError }}">{{ $message }}</p>
          @enderror
        </div>
      </div>
    </section>

    {{-- Mode manual --}}
    <section class="{{ $kelasKartu }}" x-show="mode === 'manual'" x-cloak>
      <div class="{{ $kelasHeader }}">
        <span class="{{ $kelasIkon }}">
          <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487zm0 0L19.5 7.125" />
          </svg>
        </span>
        <div>
          <h2 class="{{ $kelasJudul }}">Data Manual (Luar SPK)</h2>
        </div>
      </div>

      <div class="{{ $kelasKartuBody }}">
        <div class="grid gap-4 lg:grid-cols-2">
          <div>
            <label for="nomor_spk" class="{{ $kelasLabel }}">Nomor Referensi</label>
            <input id="nomor_spk" name="nomor_spk" type="text" maxlength="150"
              value="{{ old('nomor_spk', $uangMasuk?->nomor_spk) }}" class="{{ $kelasInput }}">
            @error('nomor_spk')
              <p class="{{ $kelasError }}">{{ $message }}</p>
            @enderror
          </div>
          <div>
            <label for="nama_pekerjaan" class="{{ $kelasLabel }}">Keterangan Pekerjaan / Sumber</label>
            <input id="nama_pekerjaan" name="nama_pekerjaan" type="text" maxlength="255"
              value="{{ old('nama_pekerjaan', $uangMasuk?->nama_pekerjaan) }}" class="{{ $kelasInput }}">
            @error('nama_pekerjaan')
              <p class="{{ $kelasError }}">{{ $message }}</p>
            @enderror
          </div>
        </div>
      </div>
    </section>

    {{-- Detail penerimaan --}}
    <section class="{{ $kelasKartu }}">
      <div class="{{ $kelasHeader }}">
        <span class="{{ $kelasIkon }}">
          <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
          </svg>
        </span>
        <div>
          <h2 class="{{ $kelasJudul }}">Detail Penerimaan</h2>
        </div>
      </div>

      <div class="{{ $kelasKartuBody }}">
        <div class="grid gap-4 lg:grid-cols-2">
          <div>
            <label for="tanggal" class="{{ $kelasLabel }}">Tanggal Masuk <span class="text-error-600 dark:text-error-400">*</span></label>
            <input id="tanggal" name="tanggal" type="date" required max="{{ now()->format('Y-m-d') }}"
              value="{{ old('tanggal', $uangMasuk?->tanggal?->format('Y-m-d') ?? now()->format('Y-m-d')) }}"
              class="{{ $kelasInput }}">
            <p class="mt-1 text-theme-xs text-gray-500 dark:text-gray-400">Tidak boleh melewati hari ini.</p>
            @error('tanggal')
              <p class="{{ $kelasError }}">{{ $message }}</p>
            @enderror
          </div>
          <div>
            <label for="jumlah" class="{{ $kelasLabel }}">Jumlah (Rp) <span class="text-error-600 dark:text-error-400">*</span></label>
            <input id="jumlah" name="jumlah" type="text" inputmode="numeric" required autocomplete="off"
              value="{{ old('jumlah', \App\Support\Format::untukInputUang($uangMasuk?->jumlah)) }}" placeholder="0"
              x-init="$el.value = ($el.value || '').replace(/\D+/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.')"
              x-on:input="$el.value = $el.value.replace(/\D+/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.')"
              class="{{ $kelasInput }} angka">
            <p class="mt-1 text-theme-xs text-gray-500 dark:text-gray-400">
              Pemisah ribuan otomatis. Tidak boleh melebihi sisa piutang SPK.
            </p>
            @error('jumlah')
              <p class="{{ $kelasError }}">{{ $message }}</p>
            @enderror
          </div>
          <div>
            <label for="mitra_id" class="{{ $kelasLabel }}">Mitra / Pengirim</label>
            <select id="mitra_id" name="mitra_id" class="{{ $kelasInput }}">
              <option value="">(Tanpa mitra)</option>
              @foreach ($daftarMitra as $id => $nama)
                <option value="{{ $id }}" @selected((string) old('mitra_id', $uangMasuk?->mitra_id) === (string) $id)>
                  {{ $nama }}
                </option>
              @endforeach
            </select>
            @error('mitra_id')
              <p class="{{ $kelasError }}">{{ $message }}</p>
            @enderror
          </div>
          <div>
            <div class="flex items-center justify-between gap-2">
              <label for="keterangan" class="{{ $kelasLabel }}">Keterangan</label>
              @if (! $modeUbah)
                <button type="button"
                  onclick="const a = document.getElementById('akun')?.value === 'bank' ? 'Bank' : 'Kas'; document.getElementById('keterangan').value = 'Saldo Awal ' + a; const s = document.getElementById('spk_id'); if (s) s.value = ''; const manual = document.querySelector('input[name=mode][value=manual]'); if (manual) { manual.checked = true; manual.dispatchEvent(new Event('change', { bubbles: true })); }"
                  class="text-theme-sm font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400">
                  + Tandai sebagai Saldo Awal
                </button>
              @endif
            </div>
            <input id="keterangan" name="keterangan" type="text" maxlength="255"
              value="{{ old('keterangan', $uangMasuk?->keterangan) }}"
              placeholder="mis. termin 1" class="{{ $kelasInput }}">
            @error('keterangan')
              <p class="{{ $kelasError }}">{{ $message }}</p>
            @enderror
          </div>
        </div>
      </div>
    </section>

    {{-- Bukti --}}
    <section class="{{ $kelasKartu }}">
      <div class="{{ $kelasHeader }}">
        <span class="{{ $kelasIkon }}">
          <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13" />
          </svg>
        </span>
        <div>
          <h2 class="{{ $kelasJudul }}">Bukti Penerimaan</h2>
          <p class="{{ $kelasSubjudul }}">
            JPG, PNG, WEBP, atau PDF.
          </p>
        </div>
      </div>

      <div class="{{ $kelasKartuBody }}">
        @if ($buktiLama !== [])
          <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            @foreach ($buktiLama as $path)
              @php
                $namaBerkas = basename($path);
                $ekstensi = strtolower(pathinfo($namaBerkas, PATHINFO_EXTENSION));
                $gambar = in_array($ekstensi, ['jpg', 'jpeg', 'png', 'webp'], true);
              @endphp
              <div class="group relative flex flex-col overflow-hidden rounded-xl border border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-950/40">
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
                    @click="window.dispatchEvent(new CustomEvent('bks-confirm', { detail: { title: 'Hapus Berkas', message: 'Hapus berkas nota ini? File asli akan dihapus dari penyimpanan.', confirmText: 'Ya, Hapus', isDanger: true, onConfirm: () => { const fd = new FormData(); fd.append('_token', document.querySelector('meta[name=csrf-token]').content); fd.append('jenis', 'Uang Masuk'); fd.append('id', '{{ $uangMasuk->id }}'); fd.append('path', '{{ $path }}'); fetch('{{ route('panel.receipts.hapus-berkas') }}', { method: 'POST', body: fd }).then(() => location.reload()); } } }))"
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

        <div>
          <label for="bukti" class="{{ $kelasLabel }}">Tambah Berkas</label>
          <input id="bukti" name="bukti[]" type="file" multiple
            accept="application/pdf,image/jpeg,image/png,image/webp"
            class="mt-1.5 block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-1.5 file:text-xs file:font-medium focus:border-brand-500 focus:outline-hidden focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:file:bg-white/10">
          @error('bukti.*')
            <p class="{{ $kelasError }}">{{ $message }}</p>
          @enderror
        </div>
      </div>
    </section>

    <div class="flex flex-wrap items-center justify-end gap-3" x-data="{ submitDisabled: false }">
      <a href="{{ $kembali ?? route('panel.cash-in.index') }}"
        class="inline-flex h-11 items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-5 text-sm font-semibold text-gray-700 shadow-theme-xs transition-colors hover:bg-gray-50 focus:outline-hidden focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">
        Batal
      </a>
      <button type="submit"
        @click="if (submitDisabled) { $event.preventDefault(); return; } submitDisabled = true; $el.closest('form').submit();"
        :disabled="submitDisabled"
        :class="{ 'opacity-60 cursor-not-allowed': submitDisabled }"
        class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-brand-600 px-5 text-sm font-semibold text-white shadow-theme-xs transition-colors hover:bg-brand-700 focus:outline-hidden focus:ring-2 focus:ring-brand-500/20">
        <svg x-show="submitDisabled" class="h-4 w-4 animate-spin text-white" fill="none" viewBox="0 0 24 24" style="display: none;">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
        </svg>
        <span x-text="submitDisabled ? 'Menyimpan...' : '{{ $modeUbah ? 'Simpan Perubahan' : 'Simpan Uang Masuk' }}'">
          {{ $modeUbah ? 'Simpan Perubahan' : 'Simpan Uang Masuk' }}
        </span>
      </button>
    </div>
  </form>
</x-layouts.app>
