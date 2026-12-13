# AGENTS.md

MAXPORT membantu eksportir menyiapkan produk dan dokumen ekspor.

- Mulai dari [docs/README.md](docs/README.md) untuk cara kerja repo dan pengembangan lokal.
- Gunakan [PRD](docs/PRD.md) untuk cakupan produk, [Architecture](docs/ARCHITECTURE.md) untuk batas modul, [API](docs/API.md) untuk bentuk data, dan [Design](docs/DESIGN.md) untuk alur UI.
- Kode Laravel ada di `web/`. Identifikasi HS Code dijalankan di Laravel. Data referensi yang dikelola pengembang ada di seeder, dan aplikasi membacanya dari PostgreSQL.
- Folder `ai/` berisi FastAPI untuk OCR dokumen. Pemeriksaan isi dokumen terhadap spesifikasi produk akan dibangun di modul ini.
- Pertahankan perbedaan antara kandidat HS Code, kode hasil review, dan persyaratan dokumen yang sudah dikurasi.
- Perbarui dokumentasi terkait saat perilaku, kontrak, atau arsitektur berubah.
