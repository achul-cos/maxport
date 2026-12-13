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

## Integrasi Laravel ke FastAPI

Kontrak REST reviewer belum ditetapkan. Rencana alurnya adalah Laravel memberikan dokumen yang sudah diisi, spesifikasi produk terkait, dan identitas template. FastAPI mengembalikan hasil pemeriksaan kelengkapan dan kesesuaian, beserta daftar temuan yang dapat ditindaklanjuti pengguna. Endpoint, autentikasi antarservice, cara mengirim file, dan skema respons akan dirancang bersama tim AI.
