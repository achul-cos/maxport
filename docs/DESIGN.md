# Desain alur pengguna

## Menambahkan produk

Tombol **New Product** membuka empat langkah.

1. **Category & Type**: memilih kategori dan jenis produk.
2. **Product Information**: nama, spesifikasi teknis, kuantitas (bilangan bulat), harga, berat, dan kemasan.
3. **Product Description**: deskripsi produk.
4. **Product Images**: sampai delapan gambar, boleh dilewati. Gambar pertama menjadi sampul. Berkas langsung diunggah begitu dipilih.

Tabel di My Products punya kolom aksi untuk melihat detail dan menghapus. Produk yang sudah punya dokumen ekspor tidak bisa dihapus.

Setelah selesai, pengguna masuk ke halaman detail produk. Panel HS Code di halaman itu menampilkan kandidat, alasan, referensi, dan status review. Jika kandidat belum ditemukan, produk tetap tersimpan dengan status **HS review needed** dan panel menunjukkan spesifikasi yang perlu diperiksa. Draft bisa dilanjutkan dari dashboard atau daftar produk.

Gunakan bahasa yang mencerminkan statusnya. Kandidat tidak boleh ditampilkan seolah sudah terverifikasi.

## Dashboard dan navigasi

Dashboard berpusat pada produk: ringkasan jumlah, hal yang perlu ditindaklanjuti, produk terbaru, sebaran kategori, dan dokumen terbaru. Menu dikelompokkan menjadi Products, Export, dan Account. Isinya diatur di `web/config/maxport.php`.

## Persiapan dokumen

Tampilkan dokumen yang tersedia untuk produk pengguna. Di formulir dokumen, jelaskan data yang sudah terisi dan kolom yang perlu dilengkapi. Pendukung seperti penjelasan sumber dan peringatan verifikasi ditampilkan di halaman web.

Empat jenis dokumen tersedia: Commercial Invoice, Packing List, Shipping Instruction, dan PEB Draft. PEB Draft hanya lembar persiapan data dan selalu diberi penanda bukan dokumen resmi Bea Cukai. Negara tujuan, negara asal, pembeli, dan syarat transaksi tidak diisi otomatis pada PEB Draft.

Document History menampilkan semua dokumen pengguna dengan pencarian dan filter jenis, status, serta produk. Status berkas DOCX ditampilkan terpisah. Jika berkas hilang, catatan dan datanya tetap ada sehingga DOCX bisa dibuat ulang.

## Pemeriksaan dokumen yang direncanakan

Setelah pengguna mengunggah dokumen yang telah diisi, tampilkan hasil pemeriksaan sebagai **Sesuai** atau daftar temuan. Setiap temuan menyebutkan kolom terdampak, alasan, dan tindakan yang bisa dilakukan. Contohnya, tampilkan bahwa kolom jumlah kosong atau bahwa tegangan di dokumen berbeda dari spesifikasi produk.

## Antarmuka saat ini

Laravel memakai Blade, Tailwind v4, dan aset Vite dari `web/`. Komponen formulir, navigasi, dan status berada di `web/resources/views/components/`. Warna merek utama adalah `#0051D5`.

Token desain dan komponen CSS dikelola di `web/resources/css/app.css`.
