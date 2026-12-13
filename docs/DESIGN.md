# Desain alur pengguna

## Identifikasi produk

Pengguna memilih produk dan mengisi spesifikasi. Formulir menampilkan pertanyaan sesuai kategori dan jawaban sebelumnya. Jika data belum cukup, pengguna perlu melihat pertanyaan yang harus dijawab agar identifikasi bisa dilanjutkan. Hasil menampilkan kandidat HS Code, alasan, referensi yang tersedia, dan status review.

Gunakan bahasa yang mencerminkan statusnya, seperti **Kandidat HS Code**, **Data belum cukup**, atau **Perlu tinjauan**. Saat kandidat tersedia, pengguna dapat melanjutkan ke modul dokumen dengan konteks produk yang sama.

## Persiapan dokumen

Tampilkan dokumen yang tersedia untuk kasus pengguna. Di formulir dokumen, jelaskan data yang sudah terisi dan kolom yang perlu dilengkapi. Pendukung seperti penjelasan sumber dan peringatan verifikasi ditampilkan di halaman web.

## Pemeriksaan dokumen yang direncanakan

Setelah pengguna mengunggah dokumen yang telah diisi, tampilkan hasil pemeriksaan sebagai **Sesuai** atau daftar temuan. Setiap temuan menyebutkan kolom terdampak, alasan, dan tindakan yang bisa dilakukan. Contohnya, tampilkan bahwa kolom jumlah kosong atau bahwa tegangan di dokumen berbeda dari spesifikasi produk.

## Antarmuka saat ini

Laravel memakai Blade, Tailwind v4, dan aset Vite dari `web/`. Komponen formulir, navigasi, dan status berada di `web/resources/views/components/`. Warna merek utama adalah `#0051D5`.

Token desain dan komponen CSS dikelola di `web/resources/css/app.css`.
