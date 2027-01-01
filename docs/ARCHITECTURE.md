# Arsitektur MAXPORT

## Komponen

| Komponen | Tanggung jawab |
| --- | --- |
| `web/` | Laravel, Blade, dan Vite. Menangani autentikasi, produk, klasifikasi HS, dan dokumen. |
| PostgreSQL | Menyimpan produk, jawaban, hasil klasifikasi, metadata dokumen, dan data referensi terkurasi. |
| RustFS | Menyimpan dokumen pada bucket privat. Laravel mengotorisasi akses dan meneruskan unduhan. |
| `ai/` | FastAPI untuk ekstraksi OCR gambar dokumen dengan Tesseract dan OpenCV. |
| Caddy | Pintu masuk HTTPS produksi untuk `www.maxport.my.id`. |

## Identifikasi HS Code

`HsIdentificationSeeder` mengisi katalog produk, aturan kandidat dari seeder Laravel, dan dataset USB-C. Dataset USB-C disimpan sebagai data referensi berstruktur JSON di PostgreSQL. Laravel membaca pertanyaan, aturan, dan sumber dari database. Hasil USB-C menyimpan hash aturan klasifikasi yang digunakan. Hash untuk hasil baru dihitung dari aturan yang tersimpan, sedangkan nilai hash pada hasil lama tetap tercatat pada kasus asal.

Sumber rujukan dan contoh evaluasi dari prototipe USB-C ikut dipindahkan ke seeder. Catatan Indonesia dan Singapura adalah bahan kurasi untuk katalog persyaratan dokumen yang direncanakan.

## Dokumen dan reviewer

Laravel memakai hasil identifikasi untuk menyiapkan Commercial Invoice. Service `ai` menyediakan OCR di `http://ai:8000` pada network `maxport` yang juga dipakai Laravel. Port service OCR hanya tersedia di network Docker. Pipeline mengolah gambar, mengenali jenis dokumen, mengekstrak kolom, dan memeriksa sebagian format kolom. Laravel mengirim dokumen unggahan ke service ini, lalu `InvoiceReviewer` memeriksa hasil Commercial Invoice dengan aturan tetap dan membandingkannya dengan `ExportDocument` milik pengguna. Hasil OCR disimpan di session. Pembandingan terhadap spesifikasi teknis produk masih direncanakan.

`web/Dockerfile` membangun image dan memuat konfigurasi Nginx, PHP-FPM, dan Supervisor. `compose.yml` menentukan perintah startup untuk setup, web, dan worker. `compose.prod.yml` menambahkan konfigurasi produksi dan ingress Caddy. Workflow GitHub saat ini menjalankan pemeriksaan CI. Rancangan deployment otomatis dari `main` menyusul.
