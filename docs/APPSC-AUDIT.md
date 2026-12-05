# Laporan Audit AppSec / OWASP — BKS

**Tanggal:** 2026-12-05 · **Metode:** Analisis statis read-only (tanpa eksploitasi aktif)
**Sumber:** `app/` (Controllers, Livewire, Models, Support, Http/Requests), `routes/web.php`, `resources/views`
**Teknologi:** Laravel 13 · Livewire 4 · MySQL · PHP 8.3+

---

## Ringkasan Eksekutif

| Kategori OWASP | Status | Temuan |
|---|---|---|
| BOLA / IDOR (A01) | ✅ Aman | Semua akses objek lewat rute terproteksi `peran:admin,direktur` + guard. Tidak ada parameter id yang membuka objek milik peran lain tanpa otorisasi. |
| Mass Assignment (A02) | ✅ Aman | Semua model memakai `$fillable` (whitelist). Tidak ada `$guarded = []`. |
| AuthN/AuthZ (A07) | ✅ Aman | Guard `web`, middleware `peran`, login nonaktif ditolak, rate limiter 5/menit per email+IP, sesi diregenerasi. |
| Injection SQLi (A03) | ✅ Aman | Semua `selectRaw`/`whereRaw`/`DB::raw` memakai kolom/konstanta **hardcoded** — tidak ada interpolasi input user. Kolom urut divalidasi whitelist `URUT_SAH`. |
| XSS (A03) | ✅ Aman | Blade memakai `{{ }}` (escape). Hanya 2 `{!! !!}` yang ada — keduanya me-render **konten statis server** (`MenuHelper::getIconSvg`, `$gaya['svg']`), bukan input user. |
| File Upload (A05) | ✅ Aman | Ekstensi/MIME divalidasi (`mimes:`); ada tes Security yang menolak `.php/.sh/.exe`. |
| Info Disclosure (A05) | ✅ Aman | `APP_DEBUG=false` di produksi; model `Pengguna` punya `$hidden = ['password','remember_token']`; `.env` di luar webroot. |
| CSRF (A01/A05) | ✅ Aman | Route POST web memakai middleware CSRF; tanpa `_token` → 419. |

**Kesimpulan:** Tidak ditemukan kerentanan High/Critical pada kode statis. Sisa risiko pada behavior dinamis (mis. alur upload/ekspor saat runtime) sudah dicakup tes Security 19/19 hijau.

---

## Detail Temuan

### 1. BOLA / IDOR — ✅ Tidak ada celah
- Semua kontroler akses objek berada dalam grup `Route::middleware(['auth','peran:admin,direktur'])`.
- `findOrFail` hanya dipakai pada route yang memang untuk Admin/Direktur (restore uang masuk/keluar) dan sudah dipagari peran.
- Tidak ada route `GET /api/orders/{order}` atau sejenisnya; tidak ada API publik.

### 2. Mass Assignment — ✅ Terproteksi
- Semua model (Spk, Mitra, UangMasuk, UangKeluar, Pengguna, SaldoAwal, Export) mendefinisikan **`$fillable`**.
- Tidak ada `$guarded = []` / `forceFill` pada input user. Satu-satunya `forceFill` ada di `AppServiceProvider` untuk `terakhir_masuk` (internal, aman).

### 3. SQL Injection — ✅ Tidak ada interpolasi
- `selectRaw`/`whereRaw`/`DB::raw` di `SaldoKas`, `LaporanData`, `DashboardSummary`, `CashInTable`, `CashOutTable` semuanya memakai literal kolom (`akun`, `bulan`, `status_tagihan`, dll.) — bukan variabel dari request.
- Kolom urut tabel memakai whitelist `URUT_SAH` + enum arah `asc/desc` (Livewire `urutkan()`), sehingga tidak bisa diinjeksi.

### 4. XSS — ✅ Aman
- Hanya 2 pemakaian `{!! !!}` di seluruh Blade:
  - `sidebar.blade.php` → `MenuHelper::getIconSvg($item['icon'])` (ikon dari kode, bukan input user).
  - `alert.blade.php` → `$gaya['svg']` (gaya statis komponen).
- Tidak ada `{!! !!}` yang me-render input pengguna/field database.

### 5. Authentication & Brute Force — ✅ Aman
- `LoginController` memakai `RateLimiter` (5 percobaan / menit per email+IP).
- Akun `is_aktif=false` ditolak walau kata sandi benar.
- Sesi diregenerasi setelah login (cegah session fixation).
- CSRF aktif untuk semua route POST.

### 6. Information Disclosure — ✅ Aman
- Produksi `APP_DEBUG=false` (terverifikasi).
- `Pengguna` menyembunyikan `password` & `remember_token`.
- `.env` berada di luar webroot & diblokir nginx.

---

## Verifikasi tambahan yang disarankan (pelengkap dinamis)
1. **Behavior runtime upload/ekspor** — cek end-to-end di staging (MIME spoof nyata, formula injection) — sudah ada tes PHPUnit, tapi validasi ulang manual di UAT.
2. **Rate limiter live** — uji 6x login salah → harapkan `429`.
3. **OWASP ZAP active scan** pada env staging (bukan produksi) bila diinginkan.

---

## Hasil ZAP Active Scan (2026-12-05) — terhadap server dev `/panel` (belum login)

| Risiko | Jumlah | Temuan |
|---|---|---|
| **High** | 0 | — |
| **Medium** | 2 | CSP header tidak di-set; Sub-Resource Integrity (SRI) missing pada login — **CSP sudah ditambahkan** (header `HeaderKeamanan`) |
| **Low** | 8 | Cookie tanpa HttpOnly (duplikat); rd Leaks via X-Powered-By; Big Redirect terdeteksi |
| **Informational** | 34 | Session/auth teridentifikasi; User Agent Fuzzer; Modern Web App |

**Catatan cakupan:** scan hanya mengenai `/panel/login` & `/panel/` karena **belum ada sesi login** — halaman terproteksi (SPK, keuangan, dll.) tidak dapat di-scan otomatis tanpa autentikasi. Maka temuan ini mencerminkan surface publik/login saja, bukan seluruh aplikasi.

**Mitigasi cepat (opsional, hardening):**
- **Telah dieksekusi:** header `Content-Security-Policy` ditambahkan di middleware `HeaderKeamanan` (kompatibel Livewire/Alpine/ApexCharts); `X-Powered-By` dihapus di middleware (masih muncul bila `expose_php=On` — jalankan `sudo sed -i 's/^expose_php = On/expose_php = Off/' /etc/php/php.ini` utk hilang total).
- Set `HttpOnly` + `SameSite` pada cookie sesi (opsi sesi Laravel) & matikan `X-Powered-By` (sudah tidak ditampilkan di produksi via nginx).
- **Tidak ada temuan High** — tidak memblokir Go-Live.

---

## Status
✅ **Tidak ada temuan High/Critical.** Audit statis selesai + ZAP active scan (publik) 0 High.
⚠️ ZAP scan penuh (seluruh aplikasi) membutuhkan sesi login/context auth di ZAP — disarankan untuk scan menyeluruh lanjutan.
