# Rancangan Pengujian STLC — Sistem Informasi SPK & Kontrol Keuangan (BKS)

**Disusun untuk:** PT Barelang Kontraktor Sarana (Batam)
**Teknologi nyata (sesuai repo):** Laravel `^13.17` · PHP `^8.3` · Livewire `^4.4` · Blade + TailAdmin · Tailwind v4 · MySQL/MariaDB
**Peran penguji:** Principal QA Architect · SDET · AppSec Engineer
**Cakupan:** STLC penuh (Tahap 1–6) — Black Box, White Box (PHPUnit), Grey Box/API (adaptasi), Performance, Penetration (OWASP)

> **Catatan adaptasi teknis:** Proyek BKS **tidak memiliki `routes/api.php`** (aplikasi web + Livewire, tanpa Sanctum/Passport token JSON API). Maka bagian "API Testing" diadaptasi menjadi: (a) pengujian **endpoint HTTP form internal** (POST `panel/*`) via Postman/Bruno tanpa Bearer — memakai sesi cookie CSRF; dan (b) pengujian **request/response Livewire**. Batas kredensial & CSRF tetap dijelaskan agar pola tetap berlaku bila nanti ada API terpisah.

---

## 0. Ringkasan Eksekutif & Fakta Dasar Proyek

| Item | Nilai |
|---|---|
| Stack | Laravel 13, Livewire 4, Blade/TailAdmin, MySQL, PHP 8.3+ |
| Skema | 5 tabel domain: `mitra`, `spk`, `uang_masuk`, `uang_keluar`, `pengguna` |
| Role | **Admin** (input) · **Direktur** (full akses, kelola Pengguna) |
| Aturan bisnis inti | `piutang = nilai_spk − sudah_diterima`; SPK `Dibatalkan` menolak transaksi baru; uang masuk ≤ piutang; tanggal transaksi ≤ hari ini; sinkronisasi status tagihan otomatis; nominal `DECIMAL(18,2)`; soft delete |
| Baseline suite | 513 tes / 2064 asersi hijau; Pint bersih; composer/npm audit bersih (setelah update symfony 8.2.0 & ws 8.23.1) |
| Struktur tes | `tests/Unit` (6) · `tests/Feature` (68) · `tests/E2E` (1) · `tests/Security` (2) — gaya PHPUnit class-based |
| Environment tes | `.env.testing` (gitignored) → `bks_test` terpisah; `QUEUE_CONNECTION=sync`; `MAIL_MAILER=array`; `SESSION_DRIVER=array` |

---

## 1. TAHAP 1 & 2 — REQUIREMENT ANALYSIS & MASTER TEST PLAN

### 1.1 Analisis celah kebutuhan & potensi celah logika bisnis

| # | Area | Potensi celah / ambiguitas | Tindakan QA |
|---|---|---|---|
| A1 | Piutang | Rumus `piutang = nilai_spk − sudah_diterima` tanpa retensi. Risiko: jika uang masuk melebihi piutang karena akumulasi multi-nota | Wajib tes BVA batas piutang & akumulasi multi-kartu (sudah ada `test_unggah_nota_multi_kartu_...`) |
| A2 | SPK Dibatalkan | Harus menolak transaksi baru; tapi transaksi lama (restore) juga harus ditolak | Tes restore uang masuk/keluar saat SPK Dibatalkan/soft-delete |
| A3 | Tanggal transaksi | Validasi `before_or_equal:today` — risiko timezone (Asia/Jakarta) & datetime | Tes boundary hari ini / kemarin / besok / tanggal valid |
| A4 | Role & otorisasi | Admin vs Direktur; Direktur full, Admin dilarang kelola Pengguna | Tes 403 untuk Admin di `/panel/users` (sudah ada) |
| A5 | Soft delete | Mitra/SPK/uang dihapus → integritas relasi & restore | Tes restore dengan batas cap piutang |
| A6 | Upload berkas | MIME spoof, path traversal, berkas yatim saat validasi gagal | Tes Security + functional |
| A7 | Ekspor | Injeksi formula CSV/XLSX, bundel ZIP cleanup | Sudah ada tes; tambah skenario boundary |

### 1.2 Strategi pengujian menyeluruh

| Level | Teknik | Tools | Lokasi |
|---|---|---|---|
| Functional / UI | Black Box (Positive/Negative/BVA/EP) | Browser (Chromium/CDP), manual | Lokal + server |
| Unit & Feature | White Box (statement/branch/path) | PHPUnit/Pest, RefreshDatabase, Factory, Http::fake | `tests/` |
| HTTP internal / Livewire | Grey Box | Postman / Bruno (mode web form) | Lokal |
| Risiko bisnis | E2E alur lengkap | `AlurBisnisE2ETest` | `tests/E2E` |
| Keamanan | AppSec / OWASP Top 10 | PHPUnit Security + ZAP (opsional) | `tests/Security`, staging |
| Performa | Load/Stress basics | k6 / JMeter (opsional), query log untuk N+1 | Staging |

### 1.3 Entry Criteria (sebelum mulai test cycle)
- [x] Kode lint bersih (`pint --test`).
- [x] `.env.testing` terkonfigurasi & DB `bks_test` terpisah.
- [x] Migrasi & seeder test deterministik (factory status SPK deterministik).
- [x] Baseline suite hijau 513/513.

### 1.4 Exit Criteria (sebelum deploy ke produksi)
- [ ] Seluruh test case baru **lulus 100%** (No-open/Deferred dijaga).
- [ ] **0 kerentanan High/Critical** terbuka; Low/Medium terdokumentasi dengan mitigasi.
- [ ] Coverage minimal: statement ≥ 70% (target pada modul inti keuangan).
- [ ] Regression suite penuh hijau + smoke test di produksi hijau.
- [ ] `npm run build` sukses & view cache dibersihkan.

---

## 2. TAHAP 3A — BLACK BOX TESTING (FUNCTIONAL & UI/UX)

Kolom: `TC-ID | Modul | Tipe | Judul | Pre-condition | Langkah | Test Data | Expected`.

### 2.1 SPK (Modul inti)

| TC-ID | Modul | Tipe | Judul | Pre-condition | Langkah | Test Data | Expected |
|---|---|---|---|---|---|---|---|
| BB-SPK-001 | SPK | Positive | Buat SPK valid | Login Admin, ada Mitra | Isi form lengkap & simpan | Nomor `SPK/2026/001`, nilai 50jt | 302 ke index, flash berhasil, DB `assertDatabaseHas` |
| BB-SPK-002 | SPK | Negative | Buat SPK tanpa nomor | Login Admin | Kirim nomor kosong | — | Validasi `nomor_spk` gagal (422/redirect + error) |
| BB-SPK-003 | SPK | BVA | Nilai SPK batas bawah | Login Admin | Isi nilai 0.01 | Rp 0,01 | Diterima |
| BB-SPK-004 | SPK | BVA | Nilai SPK negatif | Login Admin | Isi −1.000.000 | −1.000.000 | Ditolak (`nilai_spk`) |
| BB-SPK-005 | SPK | Negative | Tanggal SPK di masa depan | Login Admin | Tanggal besok | besok | Ditolak (`tanggal_spk`) |
| BB-SPK-006 | SPK | Status | Ubah status ke Dibatalkan lalu input transaksi | SPK Berjalan | Simpan transaksi uang masuk | SPK Dibatalkan | Ditolak + pesan SPK Dibatalkan |

### 2.2 Keuangan (Uang Masuk / Keluar)

| TC-ID | Modul | Tipe | Judul | Pre-condition | Langkah | Test Data | Expected |
|---|---|---|---|---|---|---|---|
| BB-KEU-001 | Uang Masuk | Positive | Catat uang masuk ≤ piutang | SPK nilai 10jt, piutang 8jt | Input 5jt | 5.000.000 | Diterima |
| BB-KEU-002 | Uang Masuk | BVA | Uang masuk melebihi piutang | SPK piutang 5jt | Input 6jt | 6.000.000 | Ditolak |
| BB-KEU-003 | Uang Masuk | Boundary | Uang masuk = sisa piutang | piutang 5jt | Input 5jt | 5.000.000 | Diterima |
| BB-KEU-004 | Uang Keluar | Negative | Nominal negatif/nol | Login Admin | Input −150.000 / 0 | −150.000 | Ditolak (sudah ada `CashOutFormTest`) |
| BB-KEU-005 | Uang Masuk | Timing | Tanggal masa depan | Login Admin | Tanggal besok | besok | Ditolak |

### 2.3 Mitra & Pengguna

| TC-ID | Modul | Tipe | Judul | Pre-condition | Langkah | Test Data | Expected |
|---|---|---|---|---|---|---|---|
| BB-MIT-001 | Mitra | Positive | Buat mitra baru | Login Admin | Isi form | Nama, kategori Mitra/Subkon | Berhasil |
| BB-MIT-002 | Mitra | Negative | Hapus mitra terikat SPK | Mitra punya SPK | Hapus | — | Diblokir + alert |
| BB-MIT-003 | Mitra | Negative | Hapus mitra tidak terikat | Mitra bebas | Hapus | — | Berhasil (soft delete) |
| BB-PGN-001 | Pengguna | Authz | Admin buka Manajemen Pengguna | Login Admin | Buka `/panel/users` | — | 403 Forbidden |
| BB-PGN-002 | Pengguna | Authz | Direktur kelola pengguna | Login Direktur | CRUD pengguna | — | Berhasil |

### 2.4 Nota & Ekspor
- BB-NOT-001: Unggah nota valid → tersimpan, tidak dobel.
- BB-NOT-002: Unggah berkas > batas ukuran → ditolak.
- BB-NOT-003: Ekstraksi nota → status berhasil/gagal.
- BB-EKS-001: Ekspor XLSX/CSV/PDF → file balik benar; bersih dari formula (sudah ada Security test).
- BB-ZIP-001: Bundel ZIP multi-spreadsheet → file ada, temp bersih.

---

## 3. TAHAP 3B — GREY BOX / API TESTING (POSTMAN & BRUNO, adaptasi web)

> Karena BKS tidak punya API JSON, skenario memakai **HTTP form internal + Livewire**. Header `Accept: application/json` hanya relevan bila endpoint mengembalikan JSON; untuk Livewire, format-nya `application/x-www-form-urlencoded` + `X-Livewire`. **CSRF** wajib untuk POST web: ambil `XSRF-TOKEN` / `_token` dari sesi.

### 3.1 Skenario utama (Postman/Bruno) — tanpa Bearer, dengan CSRF

| ID | Endpoint | Method | Skenario | Expected |
|---|---|---|---|---|
| AP-001 | `/panel/login` | POST | Login valid (form) | 302 ke `/panel` |
| AP-002 | `/panel/login` | POST | Kredensial salah | 302 back + error session |
| AP-003 | `/panel/logout` | POST | Logout | 302 ke login |
| AP-004 | `/panel/spk` | GET | Ambil list (sesi) | 200 |
| AP-005 | `/panel/partners` | POST | Simpan mitra valid | 302 + redirect |
| AP-006 | `/panel/partners` | POST | Payload tanpa CSRF | 419 Page Expired |
| AP-007 | `/panel/users` | GET | Admin akses (authz) | 403 |
| AP-008 | `/panel/cash-in/store` | POST | Nominal melebihi piutang | Error validation (redirect + `$errors`) |
| AP-009 | `/panel/reports` | GET | Report page | 200 |
| AP-010 | `/panel/backup/run` | POST | Trigger backup | 302 + flash |

### 3.2 Langkah setup di Postman/Bruno (web form)
1. **Env vars:** `BASE_URL=http://127.0.0.1:8001` (atau server), `XSRF_TOKEN`, `SESSION_COOKIE`.
2. **Login collection** pertama: GET `/panel/login` → parse `XSRF-TOKEN` cookie → simpan ke var.
3. Pada tiap POST, sertakan `_token` = `{{XSRF_TOKEN}}` dan biarkan cookie sesi terkirim otomatis.

### 3.3 Contoh script assertion (kompatibel Postman & Bruno — JavaScript)

```js
// 1. Status code
pm.test("Status 302/200 sesuai", function () {
  pm.expect(pm.response.code).to.be.oneOf([200, 302]);
});

// 2. Redirect location benar
if (pm.response.code === 302) {
  const loc = pm.response.headers.get("Location");
  pm.test("Redirect ke /panel", () => pm.expect(loc).to.include("/panel"));
}

// 3. Ada cookie sesi (auth berhasil)
pm.test("Set-Cookie sesi ada", () => {
  const sc = pm.response.headers.get("Set-Cookie");
  pm.expect(sc).to.include("laravel_session");
});

// 4. Waktu respons < 2s
pm.test("Response time < 2000ms", () => {
  pm.expect(pm.response.responseTime).to.be.below(2000);
});

// 5. Simpan token XSRF ke env untuk request berikutnya (Bruno: bd env)
const xsrf = pm.cookies.get("XSRF-TOKEN");
if (xsrf) pm.environment.set("XSRF_TOKEN", decodeURIComponent(xsrf));
```

---

## 4. TAHAP 3C — WHITE BOX TESTING (UNIT & FEATURE, PHPUnit)

> Proyek memakai **PHPUnit class-based** (`namespace Tests\Feature; declare(strict_types=1);`). Pest juga didukung; contoh berikut mengikuti konvensi yang ada.

### 4.1 Analisis coverage
- **Statement/Branch:** `Spk::piutang()`, `CashInController::store()` (percabangan `mode=spk/manual` & cap piutang), `ReceiptUploadForm::simpanSemua()` (multi-kartu, master-terpakai).
- **Path:** alur restore (SPK aktif vs Dibatalkan vs soft-deleted), ekspor per jenis.

### 4.2 Contoh Feature Test lengkap (konvensi proyek)

```php
<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Peran;
use App\Enums\StatusSpk;
use App\Models\Pengguna;
use App\Models\Spk;
use App\Models\UangMasuk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpkKeuanganFlowTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Pengguna
    {
        return Pengguna::factory()->create([
            'peran' => Peran::Admin,
            'is_aktif' => true,
        ]);
    }

    public function test_piutang_menghitung_selisih_nilai_dan_penerimaan(): void
    {
        $spk = Spk::factory()->create(['nilai_spk' => 10_000_000]);

        UangMasuk::factory()->create([
            'spk_id' => $spk->id,
            'jumlah' => 6_000_000,
        ]);

        $this->assertSame(4_000_000, (int) $spk->piutang());
    }

    public function test_uang_masuk_melebihi_piutang_ditolak(): void
    {
        $admin = $this->admin();
        $spk = Spk::factory()->create(['nilai_spk' => 10_000_000]);

        // Uang masuk 6jt (sisa piutang 4jt)
        UangMasuk::factory()->create([
            'spk_id' => $spk->id,
            'jumlah' => 6_000_000,
        ]);

        $this->actingAs($admin)
            ->post(route('panel.cash-in.store'), [
                'mode' => 'spk',
                'spk_id' => $spk->id,
                'akun' => 'kas',
                'tanggal' => now()->toDateString(),
                'jumlah' => '5_000_000',
            ])
            ->assertSessionHasErrors('jumlah');
    }

    public function test_spk_dibatalkan_menolak_transaksi_baru(): void
    {
        $admin = $this->admin();
        $spk = Spk::factory()->create(['status_spk' => StatusSpk::Dibatalkan]);

        $this->actingAs($admin)
            ->post(route('panel.cash-in.store'), [
                'mode' => 'spk',
                'spk_id' => $spk->id,
                'akun' => 'kas',
                'tanggal' => now()->toDateString(),
                'jumlah' => '1_000_000',
            ])
            ->assertSessionHasErrors('spk_id');
    }
}
```

### 4.3 Contoh Unit Test — mocking HTTP eksternal (`Http::fake()`)

```php
public function test_layanan_eksternal_di_mock_saat_ocr(): void
{
    Http::fake([
        'ocr-endpoint.dev/*' => Http::response(['text' => 'Termin 1'], 200),
    ]);

    // Panggil service yang memakai Http::...
    app(OCRService::class)->ekstraksi('path/foto.png');

    Http::assertSent(fn ($req) => str_contains($req->url(), 'ocr-endpoint.dev'));
}
```

### 4.4 Contoh `assertDatabaseHas` & `actingAs`

```php
$this->actingAs($admin)
    ->post(route('panel.partners.store'), [
        'nama' => 'PT Uji',
        'kategori' => KategoriMitra::Mitra->value,
    ])
    ->assertRedirect(route('panel.partners.index'));

$this->assertDatabaseHas('mitra', ['nama' => 'PT Uji']);
```

---

## 5. TAHAP 3D — PENETRATION TESTING & SECURITY ASSESSMENT (OWASP TOP 10)

> Gunakan **hanya pada sistem milik sendiri** (BKS). Semua skenario punya pasangan **regression test PHPUnit** di `tests/Security` (sudah ada 19 tes).

### 5.1 BOLA / IDOR (Broken Object Level Authorization)
- **Skenario:** user A mencoba `GET /panel/{objek}/{id}` milik mil B. Route binding harus diperiksa `Policy/Gate`.
- **Mitigasi Laravel:** gunakan `Route::model` + `Gate::authorize('view', $order)`; jangan andalkan hanya `findOrFail`.
- **Cek ZAP/Postman:** login sebagai A → akses ID milik B → harap 403/404.

### 5.2 Mass Assignment
- **Skenario:** kirim `is_admin`, `role`, `balance`, `user_id` pada POST/PUT.
- **Mitigasi:** pastikan model memakai `$fillable` (bukan `$guarded=[]`), dan FormRequest hanya menerima field whitelist.
- **Cek:** kirim field ekstra → verifikasi tidak tersimpan (harus `assertDatabaseMissing` untuk field sensitif).

### 5.3 Authentication & Token
- **Brute force login:** rate limiter (mis. `throttle:5,1`). Tes: 6x salah → `429 Too Many Requests`.
- **CSRF (web):** kirim POST tanpa `_token` → `419 Page Expired`.
- **Sesi:** pastikan `SESSION_DRIVER` aman & cookie `HttpOnly`/`Secure`.

### 5.4 Injection & File Upload
- **SQLi:** cek tidak ada `DB::raw`/`whereRaw` dengan input user. Tes payload `' OR '1'='1` → tidak merusak query.
- **XSS:** pastikan Blade pakai `{{ }}` (escape) bukan `{!! !!}` untuk data user; tes payload `<script>alert(1)</script>` (sudah ada).
- **Arbitrary File Upload:** cek MIME/ekstensi (`mimes:pdf,jpg,jpeg,png,webp`), spoof `application/x-php` → ditolak (sudah ada).

### 5.5 Information Disclosure
- **`APP_DEBUG`:** pastikan `false` di produksi. Cek respons 500 **tidak** menampilkan stack trace (server sudah `APP_DEBUG=false`).
- **`.env`:** pastikan di luar webroot & diblokir nginx (server sudah diamankan).
- **`$hidden`:** model Pengguna wajib `$hidden = ['password']`.

### 5.6 Template Vulnerability Report (lampirkan pada temuan)
```
[ID] SEC-001
[Severity] High (CVSS 8.1)
[Title] IDOR pada API order milik user lain
[PoC] GET /api/orders/123 (token user A) → 200 data milik B
[Dampak] Kebocoran data lintas-user
[Root cause] Tidak ada Policy; hanya findOrFail
[Rekomendasi] Tambahkan Gate::authorize('view', $order); tes Security regression
[Status] Open / Fixed
```

---

## 6. TAHAP 3E — PERFORMANCE & LOAD TESTING (DASAR)

### 6.1 Target metrik
| Metrik | Target |
|---|---|
| Response time (p95) | < 500 ms (halaman standar), < 2 dtk (ekspor/nota) |
| RPS | ≥ 50 (web biasa) |
| Error rate | < 0.1% |
| Memory (request berat) | stabil, tanpa spike OOM |

### 6.2 Skenario (k6 contoh)
```js
import http from 'k6/http';
import { check } from 'k6';

export const options = {
  stages: [
    { duration: '30s', target: 20 },
    { duration: '30s', target: 50 },
    { duration: '30s', target: 100 },
  ],
};

export default function () {
  const res = http.get('http://127.0.0.1:8001/panel/reports');
  check(res, { 'status 200': (r) => r.status === 200 });
}
```

### 6.3 N+1 detection
- Aktifkan query log (`DB::listen`) saat sweep halaman list/monitoring.
- Pastikan `with()`/`withSum()` dipakai; pantau jumlah query per halaman (target < 20 query/halaman).

---

## 7. TAHAP 4 — TEST ENVIRONMENT & TEST DATA MANAGEMENT

### 7.1 `.env.testing` (terisolasi)
```ini
APP_NAME="SPK & Kontrol Keuangan (Testing)"
APP_ENV=testing
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bks_test
DB_USERNAME=root
# (kredensial Anda, jangan ikut commit)
MAIL_MAILER=array
QUEUE_CONNECTION=sync
CACHE_STORE=array
SESSION_DRIVER=array
FILESYSTEM_DISK=public
```
> `QUEUE_CONNECTION=sync` → pekerjaan dieksekusi inline; `MAIL_MAILER=array` → email tidak terkirim.

### 7.2 Dummy data (JSON contoh)
```json
{
  "spk": { "nomor_spk": "SPK/2026/001", "nilai_spk": 50000000, "tanggal_spk": "2026-01-15" },
  "uang_masuk": { "jumlah": 20000000, "tanggal": "2026-01-20" },
  "mitra": { "nama": "PT PLN Batam", "kategori": "mitra" },
  "security_payload": { "xss": "<script>alert(1)</script>", "formula": "=SUM(A1)", "sql": "' OR '1'='1" }
}
```

### 7.3 Factory/Seeder
- Gunakan `Database\Factories\SpkFactory` (deterministik — status tidak acak).
- Tambahkan Seeder `DataUjiTestingSeeder` bila perlu (data normal + batas ekstrem).

---

## 8. TAHAP 5 — TEST EXECUTION, BUG REPORT & VULNERABILITY REPORT

### 8.1 Template Functional Bug Report
```
[BUG-FFF-001] [Modul] [Judul Ringkas]
Severity: High/Medium/Low   Priority: P1..P3
Environment: Lokal/Server, Browser, OS
Steps: 1) ... 2) ...
Actual: ...  Expected: ...
Attachments: screenshot/log
Status: New
```

### 8.2 Template Security Vulnerability Report (lihat §5.6)

### 8.3 Checklist Smoke (setiap deploy)
- [ ] `/panel/login` 200 & login Admin/Direktur berhasil.
- [ ] Dashboard memuat tanpa 500.
- [ ] Satu SPK dibuat; satu uang masuk dicatat.
- [ ] Ekspor XLSX diunduh.
- [ ] Sidebar hover membuka submenu (perbaikan terbaru).

### 8.4 Checklist Regression (setiap rilis)
- [ ] `php artisan test` penuh hijau (ekspektasi ≥ 513).
- [ ] `pint --test` bersih.
- [ ] `composer audit` & `npm audit` 0 advisories.
- [ ] `npm run build` sukses.
- [ ] Sweep halaman inti tanpa 500.

---

## 9. TAHAP 6 — TEST CLOSURE & GO-LIVE READINESS REPORT

### 9.1 Template Test Summary Report
```
Ringkasan Siklus: [versi] · [tanggal]
Total Test Case: X · Passed: Y · Failed: Z · Blocked: W
Pass rate: P% · Coverage: S%
Kerentanan: High 0 · Medium K · Low L
Perbaikan: N bug ditutup; M open (Deferred)
Keputusan: [ ] Go  [ ] No-Go
```

### Hasil coverage nyata (2026-12-05, PCOV)
- **Coverage total: 78,7–78,9%** (statement coverage, `php artisan test --coverage`).
- **100%:** Enums (semua), UangMasuk, UangKeluar, SaldoAwal, SaldoKas, BukuKasBank, DashboardSummary, LaporanData (99,2%), Providers/AppServiceProvider, Http/Middleware/HeaderKeamanan.
- **Perlu perhatian (<75%):**
  | Entitas | Coverage |
  |---|---|
  | `Http/Controllers/System/SystemController` (backup/restore/impor) | 41,0% |
  | `Jobs/EkstrakNotaOcr` | 42,1% |
  | `Services/PembacaNota` | 46,5% |
  | `Helpers/MenuHelper` | 50,0% |
  | `Models/Pengguna` | 57,1% |
  | `Support/StatusSistem` | 60,4% |
  | `Support/TandaTangan` | 65,4% |
  | `Livewire/CashOut/CashOutForm` | 68,2% |
  | `Support/AntreanOcr` | 70,0% |
  | `Support/Nota` | 71,4% |
  | `Console/Commands/RestoreDatabase` | 73,6% |
  | `Livewire/Spk/MonitoringTable` | 74,3% |
  | `Console/Commands/CekKesiapanServer` | 74,8% |
  | `Livewire/Receipt/ReceiptUploadForm` | 74,9% |
- **Tidak ada entitas 0%** (semua modul tersentuh minimal satu tes).

### 9.2 Keputusan Go/No-Go
- **Go** bila: suite hijau, 0 High/Critical terbuka, coverage ≥ target, smoke produksi lulus.
- **No-Go** bila: ada Critical/High terbuka atau regression suite tidak hijau.

---

## 10. Lampiran: Perintah & Standar Eksekusi

```bash
# Suite penuh
php artisan test --colors=never

# Coverage (butuh Xdebug/PCOV)
php artisan test --coverage

# Lint
./vendor/bin/pint --test

# Audit dependensi
composer audit
npm audit

# Build
npm run build

# Bersihkan cache
php artisan optimize:clear && php artisan view:cache
```

> **Lingkungan:** tes otomatis penuh **hanya di lokal** (server produksi memakai `composer install --no-dev` sehingga PHPUnit tidak tersedia di produksi — normal). Verifikasi produksi lewat sweep HTTP read-only + observasi header/status.
