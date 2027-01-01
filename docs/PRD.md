# PRD MAXPORT

## Tujuan

Membantu eksportir Indonesia mengubah spesifikasi produk menjadi kandidat HS Code, menyiapkan dokumen ekspor, lalu memeriksa dokumen yang sudah mereka isi.

## Alur produk

1. Pengguna masuk dan menambahkan produk beserta spesifikasinya.
2. Laravel mengevaluasi aturan klasifikasi. Saat atribut pembeda kurang, pengguna diminta melengkapinya. Hasil menyertakan kandidat HS Code atau status perlu tinjauan.
3. Modul dokumen menampilkan template. Template yang mendukung pengisian otomatis mengambil data dari produk, eksportir, dan pengiriman. Pengguna melengkapi kolom tersisa.
4. Dalam alur yang direncanakan, pengguna mengunggah dokumen yang sudah diisi. `maxport-reviewer` memeriksa kelengkapan dan mencocokkan isinya dengan data produk. Hasil sesuai menandai akhir alur MVP.

## Status cakupan

| Fitur | Status |
| --- | --- |
| Autentikasi, profil, identifikasi produk, dan riwayat | Tersedia di Laravel. |
| Pertanyaan spesifikasi dan kandidat HS Code | Tersedia untuk produk yang didukung oleh aturan Laravel. |
| Template Commercial Invoice | Tersedia dengan pengisian awal, simpan draft, preview, dan unduhan DOCX setelah validasi. |
| Daftar persyaratan ekspor berdasarkan HS Code | Direncanakan sebagai katalog yang dikurasi dari sumber rujukan. Integrasi pemerintah belum tersedia. |
| OCR gambar dokumen | Tersedia melalui FastAPI internal. |
| Unggah dokumen dari Laravel dan pemeriksaan Commercial Invoice | Tersedia. Memeriksa kelengkapan, kewajaran nilai, perhitungan, dan kecocokan dengan invoice yang dibuat di MAXPORT. |
| Pemeriksaan terhadap spesifikasi teknis produk dan jenis dokumen lain | Direncanakan. |

Katalog persyaratan nantinya menyimpan sumber, tanggal pengecekan, dan kondisi seperti negara tujuan. Status ketersediaan data harus terlihat agar pengguna bisa membedakan persyaratan yang belum diketahui dari hasil pengecekan yang sudah selesai.
