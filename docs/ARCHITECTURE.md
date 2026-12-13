# Arsitektur MAXPORT

## Komponen

| Komponen | Tanggung jawab |
| --- | --- |
| `web/` | Laravel, Blade, dan Vite. Menangani autentikasi, produk, klasifikasi HS, dan dokumen. |
| PostgreSQL | Menyimpan produk, jawaban, hasil klasifikasi, metadata dokumen, dan data referensi terkurasi. |
| RustFS | Menyimpan dokumen pada bucket privat. Laravel mengotorisasi akses dan meneruskan unduhan. |
| `ai/` | Kerangka FastAPI untuk `maxport-reviewer`, dengan Dockerfile sendiri. |
| Caddy | Pintu masuk HTTPS produksi untuk `www.maxport.my.id`. |

## Identifikasi HS Code

`HsIdentificationSeeder` mengisi katalog produk, aturan kandidat dari seeder Laravel, dan dataset USB-C. Dataset USB-C disimpan sebagai data referensi berstruktur JSON di PostgreSQL. Laravel membaca pertanyaan, aturan, dan sumber dari database. Hasil USB-C menyimpan hash aturan klasifikasi yang digunakan. Hash untuk hasil baru dihitung dari aturan yang tersimpan, sedangkan nilai hash pada hasil lama tetap tercatat pada kasus asal.

Sumber rujukan dan contoh evaluasi dari prototipe USB-C ikut dipindahkan ke seeder. Catatan Indonesia dan Singapura adalah bahan kurasi untuk katalog persyaratan dokumen yang direncanakan.

## Dokumen dan reviewer

Laravel memakai hasil identifikasi untuk menyiapkan Commercial Invoice. Pada alur berikutnya, Laravel akan meneruskan dokumen yang telah diisi beserta spesifikasi produk ke reviewer. FastAPI mengembalikan hasil pemeriksaan kepada Laravel untuk ditampilkan ke pengguna. Laravel dan reviewer akan memakai network Docker yang sama saat service reviewer diintegrasikan. Akses publik masuk melalui web.

`web/Dockerfile` membangun image dan memuat konfigurasi Nginx, PHP-FPM, dan Supervisor. `compose.yml` menentukan perintah startup untuk setup, web, dan worker. `compose.prod.yml` menambahkan konfigurasi produksi dan ingress Caddy. Workflow GitHub saat ini menjalankan pemeriksaan CI. Rancangan deployment otomatis dari `main` menyusul.
