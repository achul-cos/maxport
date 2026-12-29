"""Focused tests for export invoice OCR parsing."""

from __future__ import annotations

import unittest

from .parser import DocumentFieldParser
from .schemas import DocumentType


class ExportInvoiceParserTest(unittest.TestCase):
    def setUp(self) -> None:
        self.parser = DocumentFieldParser()

    def test_normalizes_invoice_number(self) -> None:
        text = "invoiceNo: | EOL Transport Mode: _|By Road"
        normalized = self.parser.normalize_text(text)
        fields = self.parser.parse(normalized, DocumentType.COMMERCIAL_INVOICE)

        self.assertEqual(fields["invoice_number"], "E 01")
        self.assertEqual(fields["transport_mode"], "By Road")

    def test_extracts_line_items_and_totals(self) -> None:
        text = """
invoiceNo: | EOL
invoice date: [25 December 2017
Bill To Ship To
XYZ INTERNATIONAL INC. ABC Logistics
North Zone, Berlin, Germany 123 CFS, Mundra, Gujarat, India
Diesel Engine, 6HP, 600 RPM 124099941 | 26] 28700.00] 746200.00 | 0| 0 _| _746200.000
|_2|Engine valve, tength:1somm [87089900 | 200] __63.00{_12600.00 | o| oi 12600.000
Total Amount before Tax 758800.000
Freight & Insurance 44100.00
Total Amount after Tax: 802900.00
"""
        fields = self.parser.parse(text, DocumentType.COMMERCIAL_INVOICE)

        self.assertEqual(fields["invoice_number"], "E 01")
        self.assertEqual(fields["line_items"][0]["hs_code"], "84099341")
        self.assertEqual(fields["line_items"][1]["hs_code"], "87089900")
        self.assertEqual(fields["line_items"][1]["description"], "Engine valve, length:150mm")
        self.assertEqual(fields["total_amount_after_tax"], 802900.0)

    def test_extracts_selectable_docx_table_text(self) -> None:
        text = """
COMMERCIAL INVOICE
Invoice No. | INV-DOCX-001 | Invoice Date | 2026-12-27
Reference No. | PO-77 | Currency | USD
EXPORTER (SELLER) | BUYER / IMPORTER
PT Maju Ekspor Indonesia
Jl. Industri 12, Batam
NIB: 1234567890123 | Marina Trading Pte Ltd
No. | Description of Goods | HS Code | Origin | Qty | Unit | Unit Price | Amount
1 | USB-C Cable | 8544.42.00 | Indonesia | 100 | PCS | 25.00 | 2500.00
Subtotal | 2500.00
GRAND TOTAL | 2500.00
"""
        fields = self.parser.parse(text, DocumentType.COMMERCIAL_INVOICE)

        self.assertEqual(fields["invoice_number"], "INV-DOCX-001")
        self.assertEqual(fields["invoice_date"], "2026-12-27")
        self.assertEqual(fields["currency"], "USD")
        self.assertEqual(fields["quantity"], 100.0)
        self.assertEqual(fields["unit"], "PCS")
        self.assertEqual(fields["unit_price"], 25.0)
        self.assertEqual(fields["hs_code"], "8544.42.00")
        self.assertEqual(fields["country_of_origin"], "Indonesia")
        self.assertEqual(fields["seller"]["name"], "PT Maju Ekspor Indonesia")
        self.assertEqual(fields["buyer"]["name"], "Marina Trading Pte Ltd")
        self.assertNotIn("country_codes", fields)

    def test_extracts_table_item_from_screenshot_format(self) -> None:
        text = """
COMMERCIAL INVOICE
Invoice No. | 2000 | Invoice Date | 2026-12-28
Reference No. | REF-01 | Currency | Rp
EXPORTER (SELLER) | BUYER / IMPORTER
nasrullah@gmail.com
NIB: 1234 | Buyer Test
TRADE TERMS
Incoterms: FOB
No. | Description of Goods | HS Code | Origin | Qty | Unit | Unit Price | Amount
1 | Stainless Steel Cable | 8544.42.00 | Indonesia | 20 | PCS | Rp20.000 | Rp400.000
Subtotal | Rp380.000
Discount | Rp80.000
Freight | Rp20.000
Insurance | Rp10.000
GRAND TOTAL | Rp330.000
"""
        fields = self.parser.parse(text, DocumentType.COMMERCIAL_INVOICE)

        self.assertEqual(fields["invoice_number"], "2000")
        self.assertEqual(fields["currency"], "RP")
        self.assertEqual(fields["product_description"], "Stainless Steel Cable")
        self.assertEqual(fields["hs_code"], "8544.42.00")
        self.assertEqual(fields["quantity"], 20.0)
        self.assertEqual(fields["unit"], "PCS")
        self.assertEqual(fields["unit_price"], 20000.0)
        self.assertEqual(fields["grand_total"], 330000.0)
        self.assertEqual(fields["line_items"][0]["total"], 400000.0)


if __name__ == "__main__":
    unittest.main()
