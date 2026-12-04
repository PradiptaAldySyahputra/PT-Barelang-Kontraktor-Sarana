{{--
  Form Tambah / Ubah SPK.

  Status pekerjaan & status tagihan TIDAK ada di sini - masing-masing punya
  form sendiri (./status.blade.php & ./billing.blade.php) supaya Admin tidak
  salah ubah data lain saat hanya ingin mengganti status.
--}}
@php
  use App\Enums\DikerjakanOleh;
  use App\Support\Format;
  use App\Support\Nota;

  $modeUbah = $spk !== null;
  $aksi = $modeUbah
    ? route('panel.spk.update', array_filter(['spk' => $spk, 'asal' => $asal ?? null]))
    : route('panel.spk.store');
  $nilaiAwal = old('nilai_spk', $modeUbah ? Format::untukInputUang($spk->nilai_spk) : '');
  $dokumenLama = $modeUbah ? ($spk->dokumen ?? []) : [];

  $kelasInput = 'h-11 w-full min-w-0 rounded-[10px] border border-gray-300 bg-white py-2.5 ps-4 pe-4 text-sm font-normal text-gray-800 shadow-theme-xs outline-hidden transition-colors placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-gray-500 dark:focus:border-brand-500/40';
  $kelasLabel = 'mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300';
  $kelasError = 'mt-1.5 block text-theme-xs text-error-500 dark:text-error-400';
  $kelasKartu = 'overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs';
  $kelasKartuBody = 'space-y-5 p-5 sm:p-6';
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

  // Nama ramah untuk field penting (dipakai alert ringkasan).
  $labelLapangan = [
    'nomor_spk' => 'Nomor SPK',
    'tanggal_spk' => 'Tanggal SPK',
    'nilai_spk' => 'Nilai SPK',
    'nama_pekerjaan' => 'Nama Pekerjaan',
    'mitra_id' => 'Pemberi Kerja',
    'dikerjakan_oleh' => 'Dikerjakan oleh',
    'subkon_id' => 'Mitra Subkon',
    'jenis_sumber' => 'Jenis Sumber',
    'lokasi' => 'Lokasi',
    'dokumen' => 'Dokumen',
  ];
  $lapanganError = collect($errors->keys())
    ->filter(fn (string $k): bool => isset($labelLapangan[$k]))
    ->map(fn (string $k): string => $labelLapangan[$k])
    ->unique()->values()->all();
@endphp

<x-layouts.app :judul="$judul" :keterangan="$keterangan" :kembali="$kembali ?? route('panel.spk.index')">
  <form method="POST" action="{{ $aksi }}" enctype="multipart/form-data" class="space-y-6">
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

    @if ($modeUbah)
      <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
        <div class="flex flex-col gap-4 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
          <div class="min-w-0">
            <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Nomor SPK</p>
            <p class="mt-1 truncate text-lg font-bold text-gray-900 dark:text-white angka">{{ $spk->nomorAsal() }}</p>
          </div>
          <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex rounded-md px-2.5 py-1 text-xs font-semibold {{ $badge($spk->status_spk?->warnaBadge()) }}">
              {{ $spk->status_spk?->label() ?? 'Draft' }}
            </span>
            <span class="inline-flex rounded-md px-2.5 py-1 text-xs font-semibold {{ $badge($spk->status_tagihan?->warnaBadge()) }}">
              {{ $spk->status_tagihan?->label() ?? 'Belum Ditagihkan' }}
            </span>
          </div>
        </div>
      </div>
    @endif

    <div class="grid items-start gap-6 lg:grid-cols-2">

      {{-- Data SPK --}}
      <section class="{{ $kelasKartu }}">
        <div class="{{ $kelasHeader }}">
          <span class="{{ $kelasIkon }}">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
            </svg>
          </span>
          <div>
            <h2 class="{{ $kelasJudul }}">Data SPK</h2>
            <p class="{{ $kelasSubjudul }}">
              Nomor SPK wajib unik. Pekerjaan tanpa surat resmi: isi "TANPA SPK" dan biarkan tanggal kosong.
            </p>
          </div>
        </div>

        <div class="{{ $kelasKartuBody }}">
          <div>
            <label for="nomor_spk" class="{{ $kelasLabel }}">Nomor SPK <span class="text-error-600 dark:text-error-400">*</span></label>
            <input id="nomor_spk" name="nomor_spk" type="text" required maxlength="150"
              value="{{ old('nomor_spk', $spk?->nomor_spk) }}" placeholder="mis. 0123/SPK/DAN.01.03/2026"
              class="{{ $kelasInput }}">
            @error('nomor_spk')
              <p class="{{ $kelasError }}">{{ $message }}</p>
            @enderror
          </div>

          <div class="grid gap-4 sm:grid-cols-2">
            <div>
              <label for="tanggal_spk" class="{{ $kelasLabel }}">Tanggal SPK</label>
              <input id="tanggal_spk" name="tanggal_spk" type="date"
                value="{{ old('tanggal_spk', $spk?->tanggal_spk?->format('Y-m-d')) }}"
                class="{{ $kelasInput }}">
              <p class="mt-1 text-theme-xs text-gray-500 dark:text-gray-400">Kosongkan jika TANPA SPK.</p>
              @error('tanggal_spk')
                <p class="{{ $kelasError }}">{{ $message }}</p>
              @enderror
            </div>
            <div>
              <label for="tanggal_akhir" class="{{ $kelasLabel }}">Tanggal Akhir SPK</label>
              <input id="tanggal_akhir" name="tanggal_akhir" type="date"
                value="{{ old('tanggal_akhir', $spk?->tanggal_akhir?->format('Y-m-d')) }}"
                class="{{ $kelasInput }}">
              <p class="mt-1 text-theme-xs text-gray-500 dark:text-gray-400">Batas akhir pekerjaan.</p>
              @error('tanggal_akhir')
                <p class="{{ $kelasError }}">{{ $message }}</p>
              @enderror
            </div>
          </div>

          <div class="grid gap-4 sm:grid-cols-2">
            <div>
              <label for="nilai_spk" class="{{ $kelasLabel }}">Nilai SPK (Rp) <span class="text-error-600 dark:text-error-400">*</span></label>
              <div class="mt-1.5 flex items-center gap-2">
                <span class="text-theme-sm font-medium text-gray-500 dark:text-gray-400">Rp</span>
                <input id="nilai_spk" name="nilai_spk" type="text" inputmode="numeric" required
                  value="{{ $nilaiAwal }}" placeholder="0" class="{{ $kelasInput }} angka">
              </div>
              @error('nilai_spk')
                <p class="{{ $kelasError }}">{{ $message }}</p>
              @enderror
            </div>
            <div>
              <label for="jenis_sumber" class="{{ $kelasLabel }}">Jenis Sumber</label>
              <select id="jenis_sumber" name="jenis_sumber" class="{{ $kelasInput }}">
                <option value="">-</option>
                @foreach (['pln' => 'PLN', 'luar' => 'Luar', 'internal' => 'Internal', 'lainnya' => 'Lainnya'] as $nilai => $label)
                  <option value="{{ $nilai }}" @selected(old('jenis_sumber', $spk?->jenis_sumber) === $nilai)>
                    {{ $label }}
                  </option>
                @endforeach
              </select>
              @error('jenis_sumber')
                <p class="{{ $kelasError }}">{{ $message }}</p>
              @enderror
            </div>
          </div>
        </div>
      </section>

      {{-- Pekerjaan & Pelaksana --}}
      <section class="{{ $kelasKartu }}">
        <div class="{{ $kelasHeader }}">
          <span class="{{ $kelasIkon }}">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.18 2.18 0 0 0 .75-1.661V8.706c0-1.081-.768-2.015-1.837-2.175a48.114 48.114 0 0 0-3.413-.387m4.5 8.006c-.194.165-.42.295-.673.38A23.978 23.978 0 0 1 12 15.75c-2.648 0-5.195-.429-7.577-1.22a2.016 2.016 0 0 1-.673-.38m0 0A2.18 2.18 0 0 1 3 12.489V8.706c0-1.081.768-2.015 1.837-2.175a48.111 48.111 0 0 1 3.413-.387m7.5 0V5.25A2.25 2.25 0 0 0 13.5 3h-3a2.25 2.25 0 0 0-2.25 2.25v.894m7.5 0a48.667 48.667 0 0 0-7.5 0M12 12.75h.008v.008H12v-.008Z" />
            </svg>
          </span>
          <div>
            <h2 class="{{ $kelasJudul }}">Pekerjaan &amp; Pelaksana</h2>
            <p class="{{ $kelasSubjudul }}">
              Kalau pekerjaan hanya SEBAGIAN disubkonkan (mis. 5 gardu: 3 sendiri, 2 subkon), buat SPK terpisah untuk bagian yang disubkonkan.
            </p>
          </div>
        </div>

        <div class="{{ $kelasKartuBody }}">
          <div>
            <label for="nama_pekerjaan" class="{{ $kelasLabel }}">Nama Pekerjaan <span class="text-error-600 dark:text-error-400">*</span></label>
            <input id="nama_pekerjaan" name="nama_pekerjaan" type="text" required maxlength="255"
              value="{{ old('nama_pekerjaan', $spk?->nama_pekerjaan) }}"
              class="{{ $kelasInput }}">
            @error('nama_pekerjaan')
              <p class="{{ $kelasError }}">{{ $message }}</p>
            @enderror
          </div>

          <div class="grid gap-4 sm:grid-cols-2">
            <div>
              <label for="lokasi" class="{{ $kelasLabel }}">Lokasi</label>
              <input id="lokasi" name="lokasi" type="text" maxlength="255"
                value="{{ old('lokasi', $spk?->lokasi) }}" class="{{ $kelasInput }}">
              @error('lokasi')
                <p class="{{ $kelasError }}">{{ $message }}</p>
              @enderror
            </div>
            <div>
              <label for="mitra_id" class="{{ $kelasLabel }}">Pemberi Kerja / Mitra</label>
              <select id="mitra_id" name="mitra_id" class="{{ $kelasInput }}">
                <option value="">(Tanpa mitra)</option>
                @foreach ($daftarMitra as $id => $nama)
                  <option value="{{ $id }}" @selected((string) old('mitra_id', $spk?->mitra_id) === (string) $id)>
                    {{ $nama }}
                  </option>
                @endforeach
              </select>
              @error('mitra_id')
                <p class="{{ $kelasError }}">{{ $message }}</p>
              @enderror
            </div>
          </div>

          <div x-data="{ dikerjakan: '{{ old('dikerjakan_oleh', $spk?->dikerjakan_oleh?->value ?? 'sendiri') }}' }">
            <fieldset>
              <legend class="{{ $kelasLabel }}">Dikerjakan oleh</legend>
              <div class="flex flex-wrap gap-4">
                @foreach ($opsiDikerjakan as $nilai => $label)
                  <label class="inline-flex cursor-pointer items-center gap-2">
                    <input type="radio" name="dikerjakan_oleh" value="{{ $nilai }}" required
                      x-model="dikerjakan"
                      class="h-4 w-4 border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-700">
                    <span class="text-theme-sm text-gray-700 dark:text-gray-200">{{ $label }}</span>
                  </label>
                @endforeach
              </div>
              @error('dikerjakan_oleh')
                <p class="{{ $kelasError }}">{{ $message }}</p>
              @enderror
            </fieldset>

            <div class="mt-3" x-show="dikerjakan === 'subkon'" x-cloak>
              <label for="subkon_id" class="{{ $kelasLabel }}">Mitra Subkon</label>
              <select id="subkon_id" name="subkon_id" class="{{ $kelasInput }}">
                <option value="">(Pilih subkon)</option>
                @foreach ($daftarSubkon as $id => $nama)
                  <option value="{{ $id }}" @selected((string) old('subkon_id', $spk?->subkon_id) === (string) $id)>
                    {{ $nama }}
                  </option>
                @endforeach
              </select>
              <p class="mt-1 text-theme-xs text-gray-500 dark:text-gray-400">
                Belum ada subkon? Tambahkan dulu di menu Mitra dengan kategori "Subkon".
              </p>
              @error('subkon_id')
                <p class="{{ $kelasError }}">{{ $message }}</p>
              @enderror
            </div>
          </div>
        </div>
      </section>

      {{-- Pengantaran Dokumen --}}
      <section class="{{ $kelasKartu }}">
        <div class="{{ $kelasHeader }}">
          <span class="{{ $kelasIkon }}">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" />
            </svg>
          </span>
          <div>
            <h2 class="{{ $kelasJudul }}">Pengantaran Dokumen</h2>
            <p class="{{ $kelasSubjudul }}">
              Catat apakah dokumen SPK sudah diantar ke pihak terkait.
            </p>
          </div>
        </div>

        <div class="{{ $kelasKartuBody }}">
          @php $antarTerkini = collect($riwayatAntar)->last() ?? []; @endphp

          <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-800">
            <div class="grid gap-4 sm:grid-cols-2">
              <div>
                <label class="{{ $kelasLabel }}">Tanggal</label>
                <input type="date" name="pengantaran[0][tanggal]"
                  value="{{ $antarTerkini['tanggal'] ?? '' }}" max="{{ now()->format('Y-m-d') }}"
                  class="{{ $kelasInput }}">
              </div>
              <div>
                <label class="{{ $kelasLabel }}">Status</label>
                <select name="pengantaran[0][status]" class="{{ $kelasInput }}">
                  @foreach ($opsiStatusAntar as $nilai => $label)
                    <option value="{{ $nilai }}" @selected(($antarTerkini['status'] ?? 'belum') === $nilai)>
                      {{ $label }}
                    </option>
                  @endforeach
                </select>
              </div>
              <div>
                <label class="{{ $kelasLabel }}">Dibawa oleh</label>
                <input type="text" name="pengantaran[0][oleh]"
                  value="{{ $antarTerkini['oleh'] ?? '' }}" maxlength="100" placeholder="mis. pak ipul"
                  class="{{ $kelasInput }}">
              </div>
              <div>
                <label class="{{ $kelasLabel }}">Ke mana / tujuan</label>
                <input type="text" name="pengantaran[0][tujuan]"
                  value="{{ $antarTerkini['tujuan'] ?? '' }}" maxlength="100" placeholder="mis. ke imperium"
                  class="{{ $kelasInput }}">
              </div>
            </div>
            <div class="mt-4">
              <label class="{{ $kelasLabel }}">Catatan</label>
              <input type="text" name="pengantaran[0][catatan]"
                value="{{ $antarTerkini['catatan'] ?? '' }}" maxlength="255"
                placeholder="mis. revisi kuitansi dan permohonan"
                class="{{ $kelasInput }}">
            </div>
          </div>

          <div>
            <label for="keterangan" class="{{ $kelasLabel }}">Keterangan</label>
            <input id="keterangan" name="keterangan" type="text" maxlength="255"
              value="{{ old('keterangan', $spk?->keterangan) }}"
              placeholder="mis. diantar ke imperium / sudah masuk rek BKS"
              class="{{ $kelasInput }}">
            @error('keterangan')
              <p class="{{ $kelasError }}">{{ $message }}</p>
            @enderror
          </div>
        </div>
      </section>

      {{-- Dokumen --}}
      <section class="{{ $kelasKartu }}">
        <div class="{{ $kelasHeader }}">
          <span class="{{ $kelasIkon }}">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13" />
            </svg>
          </span>
          <div>
            <h2 class="{{ $kelasJudul }}">Dokumen SPK</h2>
            <p class="{{ $kelasSubjudul }}">
              Scan kontrak SPK, kuitansi tagihan, BAST, atau BAAP. PDF/JPG/PNG/WEBP, maksimal 10 berkas.
            </p>
          </div>
        </div>

        <div class="{{ $kelasKartuBody }}">
          @if ($dokumenLama !== [])
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
              @foreach ($dokumenLama as $path)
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
                    <label class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 text-theme-xs text-gray-500 dark:text-gray-400" title="Tandai untuk dihapus">
                      <input type="checkbox" name="hapus_dokumen[]" value="{{ $path }}"
                        class="h-3.5 w-3.5 rounded border-gray-300 text-error-600 dark:text-error-400 focus:ring-error-500 dark:border-gray-700">
                      Hapus
                    </label>
                  </div>
                </div>
              @endforeach
            </div>
          @endif

          <div>
            <label for="dokumen" class="{{ $kelasLabel }}">Tambah Berkas</label>
            <input id="dokumen" name="dokumen[]" type="file" multiple
              accept="application/pdf,image/jpeg,image/png,image/webp"
              class="mt-1.5 block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-1.5 file:text-xs file:font-medium focus:border-brand-500 focus:outline-hidden focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:file:bg-white/10">
            @error('dokumen.*')
              <p class="{{ $kelasError }}">{{ $message }}</p>
            @enderror
          </div>
        </div>
      </section>
    </div>

    <div class="flex flex-wrap items-center justify-end gap-3" x-data="{ submitDisabled: false }">
      <a href="{{ $kembali ?? route('panel.spk.index') }}"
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
        <span x-text="submitDisabled ? 'Menyimpan...' : '{{ $modeUbah ? 'Simpan Perubahan' : 'Simpan SPK' }}'">
          {{ $modeUbah ? 'Simpan Perubahan' : 'Simpan SPK' }}
        </span>
      </button>
    </div>
  </form>
</x-layouts.app>
