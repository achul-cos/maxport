
# MATRIX

> **Export Readiness Assistant for Indonesian Entrepreneurs**

MATRIX adalah aplikasi asistensi ekspor yang ditujukan untuk **entrepreneur dan eksportir pemula di Indonesia** yang ingin mengekspor produk elektronik ke **Singapura**.

MATRIX membantu pengguna memahami apakah spesifikasi produk mereka telah memenuhi persyaratan ekspor, sekaligus memberikan informasi mengenai dokumen yang perlu dipersiapkan sebelum melakukan proses ekspor.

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

**MATRIX hadir sebagai asisten ekspor untuk membantu eksportir pemula melakukan persiapan ekspor secara lebih terstruktur.**

MATRIX menyederhanakan proses tersebut menjadi dua tahap utama:

### 1. Product Screening

Pengguna memilih kelompok produk yang ingin diekspor dan memasukkan spesifikasi produknya.

MATRIX kemudian melakukan verifikasi terhadap spesifikasi tersebut berdasarkan persyaratan yang relevan dengan kelompok produk.

Jika ditemukan ketidaksesuaian, sistem akan memberikan:

* Bagian spesifikasi yang tidak sesuai.
* Persyaratan yang seharusnya dipenuhi.
* Penjelasan mengenai ketidaksesuaian.
* Batasan atau hal-hal yang tidak diperbolehkan berdasarkan persyaratan yang digunakan.

### 2. Document Preparation

Jika produk dinyatakan memenuhi persyaratan screening, MATRIX memberikan daftar dokumen yang perlu dipersiapkan oleh pengguna berdasarkan:

* Kelompok produk.
* Karakteristik atau spesifikasi produk.
* Kebutuhan proses ekspor yang relevan.

Dengan demikian, pengguna tidak perlu mengumpulkan informasi dokumen dari berbagai sumber secara manual.

---

## How MATRIX Works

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

Untuk menjaga fokus pengembangan MVP, MATRIX berfokus pada **produk dalam sektor elektrik/elektronik** yang memiliki aktivitas perdagangan Indonesia–Singapura.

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

Pada tahap awal, MATRIX berfokus pada:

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

MATRIX kemudian meminta spesifikasi yang relevan dengan kelompok produk tersebut, misalnya karakteristik material, rating, dan parameter teknis lainnya.

Setelah pengguna mengisi informasi:

```text
Product Specification
        ↓
MATRIX Screening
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

MATRIX kemudian menampilkan dokumen yang perlu dipersiapkan pengguna.

---

## Core Concept

MATRIX dibangun dengan konsep:

> **Screen → Verify → Guide**

### Screen

Menentukan kelompok produk dan parameter yang perlu diperiksa.

### Verify

Membandingkan informasi produk pengguna dengan persyaratan yang relevan.

### Guide

Memberikan panduan mengenai tindakan berikutnya, baik perbaikan spesifikasi maupun persiapan dokumen.

---

## Target Users

MATRIX ditujukan terutama untuk:

* Entrepreneur pemula.
* UMKM yang ingin mulai melakukan ekspor.
* First-time exporters.
* Produsen produk elektrik/elektronik yang ingin memasuki pasar Singapura.
* Individu yang membutuhkan panduan awal mengenai kesiapan ekspor.

---

## Goals

Tujuan utama MATRIX adalah:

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

MATRIX tidak dimaksudkan untuk menggantikan konsultan ekspor, regulator, atau lembaga pemerintah.

MATRIX berfungsi sebagai **first-line export readiness assistant** yang membantu pengguna memahami kondisi produknya sebelum melanjutkan ke proses ekspor yang sebenarnya.

> **From Product Specification to Export Readiness.**

---

## Future Development

Setelah MVP berhasil dikembangkan, MATRIX dapat dikembangkan lebih lanjut menjadi platform asistensi ekspor yang lebih komprehensif, seperti:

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

MATRIX merupakan **prototype/hackathon project** yang bertujuan membantu pengguna memahami persyaratan awal ekspor.

Hasil screening dan informasi yang diberikan oleh sistem **bukan merupakan keputusan resmi dari regulator atau otoritas perdagangan**.

Pengguna tetap perlu melakukan verifikasi terhadap regulasi dan persyaratan terbaru melalui sumber resmi sebelum melakukan kegiatan ekspor.

---

## Project

**MATRIX**

**Export Readiness Assistant for Indonesian Entrepreneurs**

Built for **MATRIX Hackathon**.

> **Screen. Verify. Guide. Export.**
