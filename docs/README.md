# Dokumentasi MAXPORT

MAXPORT membantu eksportir Indonesia mengidentifikasi kandidat HS Code dan menyiapkan dokumen ekspor. Laravel menangani identifikasi produk dan dokumen. Folder `ai/` berisi FastAPI untuk mengekstrak teks dan kolom dari gambar dokumen ekspor.

| Dokumen | Isi |
| --- | --- |
| [PRD](PRD.md) | Tujuan produk, cakupan saat ini, dan rencana fitur. |
| [API](API.md) | Payload internal hasil identifikasi dan batas integrasi FastAPI. |
| [Arsitektur](ARCHITECTURE.md) | Komponen sistem, alur data, dan tanggung jawab tim. |
| [Desain](DESIGN.md) | Alur pengguna dan status yang ditampilkan pada tiap tahap. |

## Pengembangan lokal

Gunakan `compose.yml` dari root proyek. `.env.example` di root adalah template bersama. Simpan konfigurasi runtime di luar repo dan set `COMPOSE_ENV_FILES` ke path file tersebut.

```sh
[ -f "$HOME/.maxport.env" ] || cp .env.example "$HOME/.maxport.env"
export COMPOSE_ENV_FILES="$HOME/.maxport.env"
docker compose build app
docker compose run --rm --no-deps app php artisan key:generate --show
```

Isi kredensial lokal dan simpan hasil pembuatan kunci sebagai `APP_KEY` di file runtime, lalu jalankan `docker compose up -d --build`. Di PowerShell, set variabel dengan `$env:COMPOSE_ENV_FILES = "<path-ke-file-runtime>"`.

Laravel tersedia di `http://localhost:8080`. Service `setup` menyiapkan bucket RustFS, menjalankan migrasi, dan mengisi data referensi HS.

Untuk menjalankan PHP langsung, atur `APP_KEY` dan pengaturan koneksi PostgreSQL sebagai variabel environment proses, lalu jalankan `composer setup` dari `web/`. Untuk menjalankan OCR saja, gunakan `docker compose --env-file .env.example up -d --build ai` dari root. Untuk pengembangan langsung dari `ai/`, pasang `requirements.txt` dan Tesseract beserta data bahasa Inggris dan Indonesia, lalu jalankan `uvicorn app.main:app --reload`.

Untuk menjalankan OCR tanpa Docker, buka terminal di folder `ai/`, pasang dependency Python dan Tesseract, lalu jalankan:

```powershell
python -m pip install -r requirements.txt
python -m uvicorn app.main:app --host 127.0.0.1 --port 8001
```

Pada `web/.env`, gunakan `AI_API_URL=http://127.0.0.1:8001`. Pastikan endpoint aktif dengan membuka `http://127.0.0.1:8001/ocr/health`.

## Integrasi berkelanjutan

Workflow MAXPORT saat ini membangun stack lokal dan memeriksa Laravel serta seeder HS. Deployment produksi otomatis setelah push ke `main` akan ditambahkan melalui GitHub Actions.
