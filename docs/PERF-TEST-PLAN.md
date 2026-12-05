# Rencana Performance & Load Testing — BKS

**Tanggal:** 2026-12-05 · **Metode:** Perencanaan + baseline dasar (N+1 sudah dicek)
**Status:** ✅ Baseline N+1 bersih · ⏳ Skenario k6 siap (belum dieksekusi penuh)

---

## 1. Target Metrik

| Metrik | Target |
|---|---|
| Response time (p95) — halaman standar | < 500 ms |
| Response time (p95) — ekspor/nota | < 2.000 ms |
| Throughput (RPS) | ≥ 50 RPS |
| Error rate | < 0,1% |
| Memory (request berat) | stabil, tanpa spike OOM |

## 2. Baseline N+1 — SUDAH diverifikasi ✅
- **Hasil:** halaman list SPK dengan `with(['mitra','uangMasuk'])` memakai **3 query** untuk 10 SPK (1 utama + 2 eager load) → **tanpa N+1**.
- Area lain (CashInTable/CashOutTable) memakai `selectRaw` agregat + eager load serupa.

## 3. Skenario k6 (config siap pakai)

```js
// load-test.js — jalankan: k6 run load-test.js
import http from 'k6/http';
import { check, sleep } from 'k6';

export const options = {
  stages: [
    { duration: '30s', target: 20 },   // warm-up
    { duration: '30s', target: 50 },   // ramping
    { duration: '30s', target: 100 },  // stress
    { duration: '15s', target: 0 },    // cool-down
  ],
  thresholds: {
    http_req_duration: ['p(95)<500'],
    http_req_failed: ['rate<0.001'],
  },
};

const BASE = 'http://127.0.0.1:8001/panel';

export default function () {
  // Login (dapatkan cookie sesi) — ganti kredensial dev
  const login = http.post(`${BASE}/login`, {
    email: 'admin@bks.test',
    password: 'bks-test-1234',
    _token: '', // isi token CSRF dari halaman login
  });

  const res = http.get(`${BASE}/spk`);
  check(res, { 'spk 200': (r) => r.status === 200 });
  sleep(1);
}
```

> **Catatan penting:** Login membutuhkan `_token` CSRF (ambil dari GET `/panel/login`). Gunakan kredensial **dev/staging** — jangan pakai kredensial produksi.

## 4. Skenario Endpoint Inti

| Endpoint | Metode | Beban | Ekspektasi |
|---|---|---|---|
| `/panel/login` | POST | 20 RPS | 302 → panel |
| `/panel/` (dashboard) | GET | 50 RPS | 200 |
| `/panel/spk` | GET | 50 RPS | 200 |
| `/panel/spk/monitoring/status` | GET | 30 RPS | 200 |
| `/panel/cash-in` | GET | 30 RPS | 200 |
| `/panel/reports` | GET | 20 RPS | 200 |
| ekspor XLSX | GET | 5 RPS | 200, file |

## 5. Risiko & Bottleneck yang Dipantau
- **Queue (OCR):** worker `bks-queue.service` harus hidup; antrean nota bisa menumpuk saat beban upload tinggi. Pantau `php artisan queue:monitor`.
- **Database:** indeks pada `spk.nomor_spk`, `uang_masuk.spk_id`, `uang_keluar.spk_id` harus ada; hindari `SELECT *` lebar di dashboard.
- **Ekspor:** operasi IO besar — pertimbangkan async/queue bila p95 > 2s.

## 6. Status Eksekusi
- ✅ N+1 verified (3 query / 10 SPK).
- ⏳ Load test k6 **belum dijalankan** (butuh staging + tool k6). Skenario di atas siap dipakai.
- ⏳ JMeter alternatif: setara, tidak disiapkan karena k6 sudah cukup.

---

## Kesimpulan
Baseline performa **sehat** (tanpa N+1). Langkah lanjutan yang disarankan: jalankan skenario k6 di **staging** sebelum rilis besar, dan pantau queue OCR saat muatan upload.
