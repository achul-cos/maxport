# PRD MAXPORT

## Tujuan

Membantu eksportir Indonesia mengubah spesifikasi produk menjadi kandidat HS Code, menyiapkan dokumen ekspor, lalu memeriksa dokumen yang sudah mereka isi.

## Alur produk

1. Pengguna masuk dan menambahkan produk lewat empat langkah: kategori dan jenis, informasi produk, deskripsi, lalu gambar (opsional, maksimal delapan).
2. Laravel mengevaluasi aturan klasifikasi. Halaman detail produk menampilkan kandidat HS Code atau status perlu tinjauan.
3. Pengguna mengisi profil usaha satu kali per akun. Modul dokumen mengisi template dari data produk dan profil usaha. Data pembeli dan syarat transaksi diisi di tiap dokumen.
4. Dalam alur yang direncanakan, pengguna mengunggah dokumen yang sudah diisi. `maxport-reviewer` memeriksa kelengkapan dan mencocokkan isinya dengan data produk. Hasil sesuai menandai akhir alur MVP.

## Status cakupan

| Fitur | Status |
| --- | --- |
| Autentikasi, profil usaha, dan pengelolaan produk | Tersedia di Laravel. |
| Pertanyaan spesifikasi dan kandidat HS Code | Tersedia untuk produk yang didukung oleh aturan Laravel. |
| Template Commercial Invoice | Tersedia dengan pengisian awal, simpan draft, preview, dan unduhan DOCX setelah validasi. |
| Daftar persyaratan ekspor berdasarkan HS Code | Direncanakan sebagai katalog yang dikurasi dari sumber rujukan. Integrasi pemerintah belum tersedia. |
| OCR gambar dokumen | Tersedia melalui FastAPI internal. |
| Unggah dari Laravel dan pemeriksaan terhadap spesifikasi produk | Direncanakan. |

Katalog persyaratan nantinya menyimpan sumber, tanggal pengecekan, dan kondisi seperti negara tujuan. Status ketersediaan data harus terlihat agar pengguna bisa membedakan persyaratan yang belum diketahui dari hasil pengecekan yang sudah selesai.
