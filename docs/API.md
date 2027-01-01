# API dan kontrak data

## Payload internal Identifikasi Produk ke Dokumen

`ExportDocumentPayload` membentuk payload di Laravel dari kasus produk milik pengguna. `DocumentController` memakainya untuk mengisi template. Kontrak ini saat ini berupa pemanggilan internal PHP.

| Bagian | Isi |
| --- | --- |
| `product_case_id` | ID kasus produk. |
| `product` | Nama, deskripsi, kategori, spesifikasi teknis, dan hasil klasifikasi. |
| `exporter` | Informasi eksportir yang diisi pengguna. |
| `shipment_and_transaction` | Kuantitas, satuan, informasi pembeli, dan rincian pengiriman atau transaksi yang tersedia. |
| `source` | Modul asal, mesin klasifikasi, dan hash aturan jika tersedia. |

Contoh ringkas bagian hasil klasifikasi dalam payload.

```json
{
  "product": {
    "name": "Kabel USB-C",
    "technical_attributes": {
      "connector_present": "yes",
      "rated_voltage_v": 5
    },
    "hs_heading_candidate": "8544",
    "hs_code_8": null,
    "hs_code_8_candidate": "85444294",
    "hs_status": "candidate_unverified",
    "hs_review_required": true,
    "hs_rule_id": "CLS004",
    "hs_reference": null
  },
  "source": {
    "module": "product_identification",
    "backend_engine": "usb_c_php_dataset",
    "backend_dataset_hash": "<sha256>"
  }
}
```

`hs_code_8_candidate` adalah usulan dari aturan Laravel. `hs_code_8` memuat kode hasil review jika tersedia. Status dan penanda review harus dipertahankan saat data dipakai oleh modul dokumen.

## API OCR internal

Service `ai` tersedia di `http://ai:8000` pada network Docker `maxport`.

| Metode dan path | Fungsi |
| --- | --- |
| `GET /ocr/health` | Memastikan Tesseract serta data bahasa tersedia. |
| `POST /ocr/classify` | Mengembalikan jenis dokumen dan skor pengenalannya. |
| `POST /ocr/extract` | Mengembalikan teks, kolom terstruktur, dan temuan validasi dasar. |
| `POST /ocr/extract/batch` | Menjalankan ekstraksi untuk hingga 10 gambar, PDF, atau DOCX. |

Kirim `multipart/form-data` dengan field `file` untuk satu dokumen atau `files` untuk beberapa dokumen. Format yang didukung adalah PDF, DOCX, JPEG, PNG, dan WebP, dengan batas 20 MiB, 24 megapiksel per halaman/gambar, serta maksimal 30 halaman untuk PDF. PDF dipisahkan menjadi gambar halaman lalu diproses oleh pipeline OCR. DOCX dibaca langsung dari paragraf dan tabel sehingga tidak melalui OCR atau konversi gambar. Format `.doc` lama tidak didukung. Query `lang` opsional menerima `eng`, `ind`, atau `eng+ind` (default). Pada endpoint ekstraksi, query `document_type` opsional dapat memilih `commercial_invoice`, `packing_list`, `bill_of_lading`, atau `certificate_of_origin`.

Untuk Commercial Invoice buatan MAXPORT dalam format DOCX, `fields` memuat data dokumen, penjual, pembeli, consignee, barang (`line_items`), syarat dagang, dan total. Kolom berisi `-` dianggap kosong. Parser tidak mengoreksi nilai dokumen: HS Code dan nomor invoice dikembalikan sesuai hasil baca, lalu HS Code yang jumlah digitnya bukan 4, 6, 8, atau 10 dilaporkan di `validation_errors`. Kolom yang hilang belum dilaporkan.

### Contoh gambar uji

Folder [`ai/sample-data/`](../ai/sample-data/) berisi gambar asli dari commit OCR `85b74b3`.

- [433934212_0017.bin.png](../ai/sample-data/433934212_0017.bin.png)
- [sample.webp](../ai/sample-data/sample.webp)
- [test_picture.jpg](../ai/sample-data/test_picture.jpg)

Untuk mencoba pipeline lewat CLI, jalankan dari folder `ai/` setelah dependensi Python dan Tesseract terpasang.

```sh
python -m app.ocr.sample sample-data/sample.webp --json
```

Tanpa `--json`, perintah menampilkan transkrip teks.

Jika FastAPI dijalankan langsung di port 8000, kirim contoh dari root proyek.

```sh
curl -F "file=@ai/sample-data/sample.webp" http://127.0.0.1:8000/ocr/extract
```

Saat Laravel dijalankan langsung di host dan FastAPI dijalankan lewat Docker Compose, publish port AI sebagai `127.0.0.1:8001:8000` dan set `AI_API_URL=http://127.0.0.1:8001` pada `web/.env`. Saat Laravel dijalankan sebagai service Docker Compose, gunakan `AI_API_URL=http://ai:8000`. Laravel secara otomatis mencoba kedua alamat sebagai fallback.

## Integrasi Laravel ke FastAPI yang direncanakan

Kontrak REST reviewer belum ditetapkan. Rencana alurnya adalah Laravel memberikan dokumen yang sudah diisi, spesifikasi produk terkait, dan identitas template. FastAPI mengembalikan hasil pemeriksaan kelengkapan dan kesesuaian, beserta daftar temuan yang dapat ditindaklanjuti pengguna. Endpoint, autentikasi antarservice, cara mengirim file, dan skema respons akan dirancang bersama tim AI.
