# Arsitektur MAXPORT

## Komponen

| Komponen | Tanggung jawab |
| --- | --- |
| `web/` | Laravel, Blade, dan Vite. Menangani autentikasi, produk, klasifikasi HS, dan dokumen. |
| PostgreSQL | Menyimpan produk, jawaban, hasil klasifikasi, metadata dokumen, dan data referensi terkurasi. |
| RustFS | Menyimpan dokumen pada bucket privat. Laravel mengotorisasi akses dan meneruskan unduhan. |
| `ai/` | FastAPI untuk ekstraksi OCR gambar dokumen dengan Tesseract dan OpenCV. |
| Caddy | Pintu masuk HTTPS produksi untuk `www.maxport.my.id`. |

## Data produk

Tabel `products` adalah satu-satunya data produk eksportir. Identifikasi HS Code, dan dokumen ekspor memakai baris yang sama. Kolom `published_at` dan `conversations.product_id` tersisa dari katalog yang sudah dihapus. `product_catalog_items` adalah referensi jenis produk beserta pertanyaan teknisnya.

`exporter_profiles` menyimpan data usaha, satu baris per pengguna. Kolom identitas dan kontaknya terenkripsi. Data pembeli hanya disimpan di `export_documents`.

`product_images` menyimpan path gambar, maksimal delapan per produk. `ProductImageProcessor` memakai ekstensi PHP `gd` (dengan WebP) dan `exif` untuk meluruskan foto, membatasi sisi terpanjang ke 1920 px, menempelkan watermark `resources/images/watermark.png` di tengah, lalu menyimpan WebP di disk dokumen privat. Berkas asli tidak disimpan. Watermark dibuat dari `public/logo/maxport-horizontal-white.svg` dengan opasitas 20%.

Kolom lama `products.exporter_information` dan `products.shipment_information` tidak dibaca aplikasi. Keduanya dipertahankan agar data pembeli dan syarat transaksi sebelum penyatuan tidak hilang.

## Identifikasi HS Code

`HsIdentificationSeeder` mengisi katalog produk, aturan kandidat dari seeder Laravel, dan dataset USB-C. Dataset USB-C disimpan sebagai data referensi berstruktur JSON di PostgreSQL. Laravel membaca pertanyaan, aturan, dan sumber dari database. Hasil USB-C menyimpan hash aturan klasifikasi yang digunakan. Hash untuk hasil baru dihitung dari aturan yang tersimpan, sedangkan nilai hash pada hasil lama tetap tercatat pada produk asal.

Sumber rujukan dan contoh evaluasi dari prototipe USB-C ikut dipindahkan ke seeder. Catatan Indonesia dan Singapura adalah bahan kurasi untuk katalog persyaratan dokumen yang direncanakan.

## Dokumen dan reviewer

Laravel memakai data produk dan profil usaha untuk menyiapkan dokumen. Service `ai` menyediakan OCR di `http://ai:8000` pada network `maxport` yang juga dipakai Laravel. Port service OCR hanya tersedia di network Docker. Pipeline mengolah gambar, mengenali jenis dokumen, mengekstrak kolom, dan memeriksa sebagian format kolom. Integrasi unggah dari Laravel dan pembandingan terhadap spesifikasi produk masih direncanakan.

`web/Dockerfile` membangun image dan memuat konfigurasi Nginx, PHP-FPM, dan Supervisor. `compose.yml` menentukan perintah startup untuk setup, web, dan worker. `compose.prod.yml` menambahkan konfigurasi produksi dan ingress Caddy. Workflow GitHub saat ini menjalankan pemeriksaan CI. Rancangan deployment otomatis dari `main` menyusul.
