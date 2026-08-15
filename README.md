<img src="public/logo/maxport-lockup-tagline.png" alt="MAXPORT" height="72">

# MAXPORT

> **Maximize Your Export, Minimize The Risk**

*Export Readiness Assistant for Indonesian Entrepreneurs*

MAXPORT adalah aplikasi asistensi ekspor yang ditujukan untuk **entrepreneur dan eksportir pemula di Indonesia** yang ingin mengekspor produk elektronik ke **Singapura**.

MAXPORT membantu pengguna memahami apakah spesifikasi produk mereka telah memenuhi persyaratan ekspor, sekaligus memberikan informasi mengenai dokumen yang perlu dipersiapkan sebelum melakukan proses ekspor.

---

## Problem

Bagi eksportir pemula, proses ekspor dapat menjadi tantangan karena informasi yang dibutuhkan tersebar di berbagai sumber dan regulasi yang cukup kompleks.

Beberapa permasalahan yang sering dihadapi antara lain:

* Sulit menemukan informasi regulasi yang relevan dengan produk.
* Informasi mengenai persyaratan ekspor tersebar di berbagai sumber.
* Eksportir kurang memahami standar atau persyaratan teknis produk yang akan diekspor.
* Kesalahan pada spesifikasi produk dapat menyebabkan proses ekspor terhambat.
* Eksportir harus mencari dan memahami berbagai dokumen yang diperlukan secara mandiri.
* Kurangnya panduan yang sederhana dan terstruktur untuk eksportir pemula.

### Problem Statement

> **Eksportir pemula sering mengalami kegagalan atau hambatan dalam proses ekspor karena kompleksitas birokrasi, informasi ekspor yang tidak terpusat, serta ketidaksesuaian spesifikasi produk dengan standar atau persyaratan yang berlaku.**

---

## Solution

**MAXPORT hadir sebagai asisten ekspor untuk membantu eksportir pemula melakukan persiapan ekspor secara lebih terstruktur.**

MAXPORT menyederhanakan proses tersebut menjadi dua tahap utama:

### 1. Product Screening

Pengguna memilih kelompok produk yang ingin diekspor dan memasukkan spesifikasi produknya.

MAXPORT kemudian melakukan verifikasi terhadap spesifikasi tersebut berdasarkan persyaratan yang relevan dengan kelompok produk.

Jika ditemukan ketidaksesuaian, sistem akan memberikan:

* Bagian spesifikasi yang tidak sesuai.
* Persyaratan yang seharusnya dipenuhi.
* Penjelasan mengenai ketidaksesuaian.
* Batasan atau hal-hal yang tidak diperbolehkan berdasarkan persyaratan yang digunakan.

### 2. Document Preparation

Jika produk dinyatakan memenuhi persyaratan screening, MAXPORT memberikan daftar dokumen yang perlu dipersiapkan oleh pengguna berdasarkan:

* Kelompok produk.
* Karakteristik atau spesifikasi produk.
* Kebutuhan proses ekspor yang relevan.

Dengan demikian, pengguna tidak perlu mengumpulkan informasi dokumen dari berbagai sumber secara manual.

---

## How MAXPORT Works

```text
┌──────────────────────┐
│        START         │
└──────────┬───────────┘
           │
           ▼
┌──────────────────────┐
│ Select Product Group │
└──────────┬───────────┘
           │
           ▼
┌──────────────────────┐
│ Product Specification│
│       Input          │
└──────────┬───────────┘
           │
           ▼
┌──────────────────────┐
│   Product Screening  │
│  & Requirement Check │
└──────────┬───────────┘
           │
       ┌───┴────┐
       │        │
   Not Match   Match
       │        │
       ▼        ▼
┌────────────┐ ┌──────────────────┐
│Compliance  │ │ Document         │
│Feedback    │ │ Preparation      │
└────────────┘ └────────┬─────────┘
                        │
                        ▼
                ┌───────────────┐
                │ Document List │
                └───────────────┘
```

---

## Initial Product Scope

Untuk menjaga fokus pengembangan MVP, MAXPORT berfokus pada **produk dalam sektor elektrik/elektronik** yang memiliki aktivitas perdagangan Indonesia–Singapura.

Produk tidak ditentukan sampai level produk yang terlalu spesifik, tetapi menggunakan **kelompok produk**.

| # | Kelompok Produk               | Nilai Impor Singapura dari Indonesia, 2025* |
| - | ----------------------------- | ------------------------------------------: |
| 1 | Electrical machines/apparatus |                                  ~US$1,52 B |
| 2 | Telecommunications apparatus  |                                 ~US$697,7 M |
| 3 | Semiconductor devices         |                                 ~US$640,1 M |
| 4 | Electrical capacitors         |                                 ~US$432,6 M |
| 5 | Insulated wires/cables        |                                 ~US$351,3 M |

> *Nilai digunakan sebagai dasar pemilihan scope produk pada tahap awal pengembangan dan dapat diperbarui berdasarkan sumber data yang digunakan oleh tim.

---

## MVP Scope

Pada tahap awal, MAXPORT berfokus pada:

### Product Screening

* Pemilihan kelompok produk.
* Pengumpulan spesifikasi produk.
* Identifikasi parameter teknis berdasarkan kelompok produk.
* Verifikasi spesifikasi terhadap persyaratan yang relevan.
* Identifikasi ketidaksesuaian.
* Pemberian feedback mengenai bagian produk yang belum memenuhi persyaratan.

### Document Preparation

* Menentukan dokumen yang relevan berdasarkan kelompok produk.
* Menampilkan daftar dokumen yang perlu dipersiapkan.
* Memberikan informasi singkat mengenai fungsi atau kebutuhan setiap dokumen.

---

## Example User Journey

Seorang entrepreneur ingin mengekspor **insulated wires/cables** dari Indonesia ke Singapura.

Pengguna memulai dengan memilih:

```text
Product Group
        ↓
Insulated Wires / Cables
```

MAXPORT kemudian meminta spesifikasi yang relevan dengan kelompok produk tersebut, misalnya karakteristik material, rating, dan parameter teknis lainnya.

Setelah pengguna mengisi informasi:

```text
Product Specification
        ↓
MAXPORT Screening
        ↓
Requirement Verification
```

Jika terdapat ketidaksesuaian:

```text
❌ Product Not Ready

Issue:
[Parameter yang tidak memenuhi persyaratan]

Requirement:
[Persyaratan yang seharusnya dipenuhi]

Recommendation:
[Hal yang perlu diperhatikan/diperbaiki]
```

Jika seluruh persyaratan yang diperiksa terpenuhi:

```text
✅ Product Passed Screening

Next Step:
Document Preparation
```

MAXPORT kemudian menampilkan dokumen yang perlu dipersiapkan pengguna.

---

## Core Concept

MAXPORT dibangun dengan konsep:

> **Screen → Verify → Guide**

### Screen

Menentukan kelompok produk dan parameter yang perlu diperiksa.

### Verify

Membandingkan informasi produk pengguna dengan persyaratan yang relevan.

### Guide

Memberikan panduan mengenai tindakan berikutnya, baik perbaikan spesifikasi maupun persiapan dokumen.

---

## Target Users

MAXPORT ditujukan terutama untuk:

* Entrepreneur pemula.
* UMKM yang ingin mulai melakukan ekspor.
* First-time exporters.
* Produsen produk elektrik/elektronik yang ingin memasuki pasar Singapura.
* Individu yang membutuhkan panduan awal mengenai kesiapan ekspor.

---

## Goals

Tujuan utama MAXPORT adalah:

1. **Simplify**
   Menyederhanakan proses memahami persyaratan ekspor.
2. **Centralize**
   Mengumpulkan informasi yang relevan ke dalam satu alur aplikasi.
3. **Screen**
   Membantu pengguna mengidentifikasi potensi ketidaksesuaian produk sejak awal.
4. **Guide**
   Memberikan langkah berikutnya kepada eksportir berdasarkan hasil screening.
5. **Reduce Risk**
   Membantu mengurangi risiko hambatan yang disebabkan oleh ketidaksesuaian spesifikasi dan ketidaksiapan dokumen.

---

## Project Vision

MAXPORT tidak dimaksudkan untuk menggantikan konsultan ekspor, regulator, atau lembaga pemerintah.

MAXPORT berfungsi sebagai **first-line export readiness assistant** yang membantu pengguna memahami kondisi produknya sebelum melanjutkan ke proses ekspor yang sebenarnya.

> **From Product Specification to Export Readiness.**
>
> **Maximize Your Export, Minimize The Risk.**

---

## Future Development

Setelah MVP berhasil dikembangkan, MAXPORT dapat dikembangkan lebih lanjut menjadi platform asistensi ekspor yang lebih komprehensif, seperti:

* Penambahan lebih banyak kelompok produk.
* Dukungan negara tujuan ekspor lainnya.
* Integrasi dengan sumber regulasi resmi.
* Regulatory knowledge base yang lebih terstruktur.
* Penjelasan regulasi menggunakan AI.
* Export readiness score.
* Checklist persiapan ekspor.
* Penyimpanan profil dan produk pengguna.
* Document checklist yang lebih dinamis.
* Integrasi dengan layanan pemerintah atau trade platform.

---

## Disclaimer

MAXPORT merupakan **prototype/hackathon project** yang bertujuan membantu pengguna memahami persyaratan awal ekspor.

Hasil screening dan informasi yang diberikan oleh sistem **bukan merupakan keputusan resmi dari regulator atau otoritas perdagangan**.

Pengguna tetap perlu melakukan verifikasi terhadap regulasi dan persyaratan terbaru melalui sumber resmi sebelum melakukan kegiatan ekspor.

---

## Tech Stack & Development

| Lapisan  | Teknologi                                             |
| -------- | ----------------------------------------------------- |
| Backend  | Laravel 13 (PHP 8.3+)                                 |
| Database | MySQL 8                                               |
| Frontend | Blade + Tailwind CSS 3 + Alpine.js (Vite)             |
| Auth     | Laravel Breeze (Blade) + Socialite (Google, opsional) |
| Deploy   | Railway (Docker build)                                |

### Menjalankan Secara Lokal

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate

mysql -u root -p -e "CREATE DATABASE maxport_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan migrate --seed   # --seed hanya membuat user demo; kuisioner Product Screening dibaca langsung dari backend-ai/, tidak perlu diseed

npm run dev          # terminal 1
php artisan serve    # terminal 2 → http://localhost:8000
```

Jalankan test: `php artisan test`

### Product Screening (backend AI)

Alur "New Export" (Products → Questionnaire → Results) disimpan di database,
bukan cuma di client, dan kuisionernya tampil **satu pertanyaan per layar**.

Hari ini, screening yang benar-benar nyata hanya tersedia untuk **satu
kombinasi**: kategori *Insulated Wires/Cables* → material **USB-C Cable** —
persis cakupan yang dimiliki dataset & rule engine tim AI Engineer
([backend-ai/](backend-ai/)). Setiap kategori/material lain ditandai jujur
sebagai **"Coming Soon"** di UI (lihat `ProductScreeningController::CATEGORIES`
/ `MATERIALS`) — bukan fallback yang berpura-pura punya kuisioner.

* **`export_sessions`** — satu baris per sesi screening: kategori, material,
  kuisioner yang di-snapshot, jawaban pengguna (bisa parsial), dan hasil
  klasifikasi akhir. Status `in_progress` atau `completed`.
* **Resumable** — jawaban di-autosave tiap kali pengguna menjawab satu
  pertanyaan (`PATCH /products/{session}/progress`, dipanggil via `fetch()`
  dari Alpine). Keluar aplikasi dan kembali lagi → buka sesi yang sama dari
  **History**, kuisioner otomatis lanjut dari pertanyaan pertama yang belum
  dijawab. Sesi yang sudah `completed` tetap bisa dilihat hasilnya kapan pun.
* **`BackendAiDataset`** — baca langsung file JSON di
  [backend-ai/usb-c-cable-dataset/](backend-ai/usb-c-cable-dataset/)
  (pertanyaan klarifikasi, aturan klasifikasi, aturan Lartas Indonesia,
  aturan impor Singapura, daftar sumber resmi) — **tidak** diduplikasi ke
  tabel database sendiri, jadi tidak pernah ada risiko drift antara dataset
  tim AI Engineer dan yang ditampilkan MAXPORT. Di-cache 5 menit
  (`Cache::remember`), bukan disimpan permanen.
* **Format jawaban mengikuti persis skema dataset** — bukan dipaksa jadi
  pilihan tetap. `answer_type` di
  [02_clarification_questions.json](backend-ai/usb-c-cable-dataset/02_clarification_questions.json)
  dipetakan apa adanya ke input di UI: `boolean` (Ya/Tidak), `enum` (dropdown
  dari `options` yang disediakan), `text` (bebas diketik), `number`/`integer`
  (input angka, dengan satuan bila ada), dan `boolean_plus_text` (kombinasi
  Ya/Tidak + penjelasan bebas — dipakai untuk pertanyaan seperti
  "Apakah kabel ini untuk telekomunikasi? Jelaskan...").
* **Pertanyaan bersyarat (`trigger`)** — beberapa pertanyaan hanya muncul
  bila pertanyaan sebelumnya dijawab dengan cara tertentu, mis.
  `"voltage_rating_v <= 1000"`. `TriggerEvaluator` (PHP,
  [app/Services/Compliance/TriggerEvaluator.php](app/Services/Compliance/TriggerEvaluator.php))
  dan salinan JS-nya di
  [products/show.blade.php](resources/views/products/show.blade.php)
  mem-parsing grammar `attribute op value` yang sama persis — hanya klausa
  yang benar-benar bisa di-parsing yang dipakai sebagai gerbang skip;
  `trigger` naratif ("shipment setup", "classification remains ambiguous")
  tidak coba ditebak dan pertanyaannya selalu ditampilkan.
* **`App\Contracts\ComplianceEngine`** — sumber pertanyaan kuisioner
  (`generateQuestionnaire()`) serta hasil klasifikasi (`evaluate()`). Tiga
  implementasi, dipilih lewat `COMPLIANCE_ENGINE`:
  * `BackendAiComplianceEngine` (default, `backend_ai`) — baca dari
    `BackendAiDataset` di atas, port langsung dari logika
    `backend-ai/app/classifier.py` (heading 8544 → subheading 8544.42 →
    8-digit HS berdasarkan material isolasi + diameter inti). Hasilnya
    adalah **kandidat klasifikasi HS**, bukan keputusan pabean resmi — lihat
    disclaimer di halaman hasil. Untuk kombinasi kategori/material selain
    USB-C Cable, melempar `ScreeningNotAvailableException` alih-alih
    berpura-pura punya jawaban. Ini yang dipakai test suite & demo tanpa
    koneksi internet.
  * `GeminiComplianceEngine` (`gemini`) — memanggil Google Gemini
    (Interactions API, structured output via `response_format`). Butuh
    `GEMINI_API_KEY`.
  * `AnthropicComplianceEngine` (`anthropic`) — memanggil Anthropic Messages
    API (tool-use, output terstruktur). Butuh `ANTHROPIC_API_KEY`.
  * Implementasi aktif di-bind lewat `AppServiceProvider` berdasarkan
    `config('compliance.driver')` — controller dan view tidak tahu (dan
    tidak perlu tahu) driver mana yang sedang jalan.
* **Testing backend AI** — `BackendAiDatasetTest` &
  `BackendAiComplianceEngineTest`
  ([tests/Feature/Services/](tests/Feature/Services/)) membaca file dataset
  *asli* (bukan fixture) dan menguji setiap cabang `classify()`/`nextSteps()`;
  `TriggerEvaluatorTest` ([tests/Unit/Services/](tests/Unit/Services/))
  menguji grammar `trigger` termasuk memastikan setiap trigger naratif nyata
  dari dataset memang tidak bisa di-parsing. `GeminiComplianceEngineTest` dan
  `AnthropicComplianceEngineTest` diuji dengan `Http::fake()`: respons
  sukses, API key kosong, HTTP non-2xx, respons tanpa payload yang
  diharapkan, dan connection error — semua tanpa memanggil API sungguhan.

> **Catatan status Gemini:** API key yang diberikan valid (lolos autentikasi),
> tapi Google telah memigrasikan endpoint publik ke "Interactions API"
> (`v1beta2/interactions`) yang perilisannya berada di luar cakupan
> pengetahuan model ini — panggilan langsung ke endpoint tersebut belum
> berhasil diverifikasi end-to-end dari lingkungan development ini.
> `GeminiComplianceEngine` sudah mengikuti kontrak resmi dari dokumentasi
> Google dan lolos seluruh test (mock), tapi sebaiknya divalidasi ulang
> dengan referensi kode Python yang sudah terbukti jalan dari AI Engineer
> tim sebelum dipakai sebagai driver produksi.

### Design System

Warna diambil langsung dari mockup UI/UX ([ui/3-52-pm](ui/3-52-pm)) — skema
Material 3 dengan source color biru `#0051D5`.

| Peran                     | Token            | Hex       |
| ------------------------- | ---------------- | --------- |
| Primary (CTA, nav aktif)  | `brand-600`      | `#0051D5` |
| Primary container         | `brand-100`      | `#DBE1FF` |
| Kartu & sidebar           | `surface`        | `#FCF8FA` |
| Latar konten              | `canvas`         | `#F8FAFC` |
| Field terisi              | `surface-field`  | `#EEEAEC` |
| Teks utama                | `ink`            | `#1B1B1D` |
| Teks sekunder             | `ink-muted`      | `#45464D` |
| Judul marketing           | `ink-navy`       | `#131B2E` |
| Sukses                    | `success-50/700` | `#DCFCE7` / `#15803D` |
| Gagal                     | `danger-100/700` | `#FFDAD6` / `#93000A` |
| Panel hero halaman auth   | `hero`           | `#C8C9D6` |

Struktur:

* Token warna, font, radius, shadow — [tailwind.config.js](tailwind.config.js)
* Kelas komponen (`btn-*`, `field-*`, `card`, `badge-*`, `alert-*`, `side-link`) — [resources/css/app.css](resources/css/app.css)
* Komponen Blade — [resources/views/components/](resources/views/components/)
  (`x-icon`, `x-card`, `x-badge`, `x-stat`, `x-empty-state`, `x-form.field`,
  `x-form.password`, `x-user-avatar`, `x-side-link`, `x-nav-link`)
* Navigasi didefinisikan sekali di [config/maxport.php](config/maxport.php)

Jangan menulis warna mentah di Blade — pakai token di atas supaya seluruh
halaman tetap satu tema. Menambah halaman baru cukup memakai `<x-app-layout>`
dan komponen yang ada.

### Logo & Aset Merek

Logo memakai bentuk yang sama dengan ikon di aplikasi: tile `brand-600` dengan
perisai (kepatuhan) dan garis naik (maximize) di dalamnya.

| Berkas                                     | Untuk                                       |
| ------------------------------------------ | ------------------------------------------- |
| `public/logo/maxport-mark.svg`             | **Master** — sumber semua aset lain         |
| `public/logo/maxport-mark-bold.svg`        | Master varian tebal, untuk ukuran ≤48px     |
| `public/logo/maxport-mark-{80,192,512}.png`| Mark PNG (dipakai `<x-application-logo>`)   |
| `public/logo/maxport-lockup.png`           | Mark + wordmark, latar transparan           |
| `public/logo/maxport-lockup-tagline.png`   | Lockup dengan tagline "Export Compliance"   |
| `public/favicon.ico`                       | Favicon 16+32+48 dalam satu berkas          |
| `public/favicon-{16x16,32x32,48x48}.png`   | Favicon PNG                                 |
| `public/apple-touch-icon.png`              | Ikon home screen iOS (180px)                |
| `public/site.webmanifest`                  | Manifest PWA                                |

Tag favicon dan manifest dipasang sekali di
[resources/views/partials/head.blade.php](resources/views/partials/head.blade.php),
yang di-include oleh semua layout.

Mengubah logo? Edit SVG master-nya lalu bangun ulang seluruh turunannya:

```bash
npm i -D puppeteer-core   # sekali saja, butuh Chrome/Edge terpasang
npm run logo
```

### Deployment

Lihat [DEPLOYMENT.md](DEPLOYMENT.md). Produksi berjalan di **Railway**,
membangun langsung dari `Dockerfile` yang sama dengan yang dipakai lokal
([railway.json](railway.json), [railway.worker.json](railway.worker.json)).

---

## Project

**MAXPORT**

**Export Readiness Assistant for Indonesian Entrepreneurs**

Built for **MATRIX Hackathon**.

> **Maximize Your Export, Minimize The Risk.**
>
> Screen. Verify. Guide. Export.
