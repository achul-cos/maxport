"""Focused tests for export invoice OCR parsing."""

from __future__ import annotations

import unittest
from pathlib import Path

from .api import _extract_docx_text
from .field_validator import FieldValidator
from .parser import DocumentFieldParser
from .schemas import DocumentType

GENERATED_INVOICE = (
    Path(__file__).resolve().parent
    / "../../../web/resources/templates/documents/commercial-invoice-inv-20261229-cywb.docx"
)


class ExportInvoiceParserTest(unittest.TestCase):
    def setUp(self) -> None:
        self.parser = DocumentFieldParser()

    def test_keeps_invoice_number_as_read(self) -> None:
        text = "invoiceNo: | EOL Transport Mode: _|By Road"
        normalized = self.parser.normalize_text(text)
        fields = self.parser.parse(normalized, DocumentType.COMMERCIAL_INVOICE)

        self.assertEqual(fields["invoice_number"], "EOL")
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

        self.assertEqual(fields["invoice_number"], "EOL")
        self.assertEqual(fields["line_items"][0]["hs_code"], "124099941")
        self.assertTrue(any(
            "124099941" in error
            for error in FieldValidator().validate(fields, DocumentType.COMMERCIAL_INVOICE)
        ))
        self.assertEqual(fields["line_items"][0]["total"], 746200.0)
        self.assertEqual(fields["total_amount_before_tax"], 758800.0)
        self.assertEqual(fields["line_items"][1]["hs_code"], "87089900")
        self.assertEqual(fields["line_items"][1]["description"], "Engine valve, tength:1somm")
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

    @unittest.skipUnless(GENERATED_INVOICE.exists(), "web/ is not part of the ai image")
    def test_extracts_invoice_generated_by_maxport(self) -> None:
        text = _extract_docx_text(GENERATED_INVOICE)
        fields = self.parser.parse(text, DocumentType.COMMERCIAL_INVOICE)

        expected = {
            "invoice_number": "INV-20261229-CYWB",
            "invoice_date": "29 December 2026",
            "reference_number": "1234",
            "currency": "IDR",
            "product_name": "Rechargeable Lithium-ion Battery",
            "product_description": "Rechargeable lithium-ion accumulator.",
            "hs_code": "85076090",
            "hs_codes": ["85076090"],
            "country_of_origin": "Indonesia",
            "quantity": 37.0,
            "unit": "PCS",
            "unit_price": 30000.0,
            "grand_total": 1110000.0,
            "incoterms": "CIF",
            "named_place": "Port Of Singapore",
            "payment_method": "Open Account",
        }
        self.assertEqual({key: fields.get(key) for key in expected}, expected)
        self.assertEqual(len(fields["line_items"]), 1)
        self.assertEqual(fields["seller"]["name"], "Achul Battery")
        self.assertEqual(fields["seller"]["address"], "Batam Center")
        self.assertEqual(fields["seller"]["nib"], "2177768786989")
        self.assertEqual(fields["buyer"]["name"], "Bidtech")
        self.assertEqual(fields["buyer"]["address"], "Menara Aria, Central Singapore")
        self.assertEqual(fields["consignee"]["name"], "Steven Marcell")
        self.assertNotIn("payment_terms", fields)
        self.assertNotIn("port_of_loading", fields)

    def test_empty_cells_do_not_shift_columns(self) -> None:
        text = """
No. | Description of Goods | HS Code | Origin | Qty | Unit | Unit Price | Amount
1 | Cable
USB-C cable |  | Indonesia |  | PCS | 25.00 | 0.00
2 | Battery | 20 | - | 1,000.125 | KG | 2.00 | 2,000.25
Subtotal | USD 2,000.25
"""
        first, second = self.parser.parse(text, DocumentType.COMMERCIAL_INVOICE)["line_items"]

        self.assertEqual(first["hs_code"], "")
        self.assertIsNone(first["quantity"])
        self.assertEqual(first["country_of_origin"], "Indonesia")
        self.assertEqual(second["hs_code"], "20")
        self.assertEqual(second["country_of_origin"], "")
        self.assertEqual(second["quantity"], 1000.125)

    def test_parses_both_number_notations(self) -> None:
        for value, dot_is_decimal, expected in (
            ("IDR 1,110,000.00", False, 1110000.0),
            ("Rp1.110.000,50", False, 1110000.5),
            ("Rp20.000", False, 20000.0),
            ("37.125", True, 37.125),
            ("746200.000", False, 746200.0),
            ("1,000", False, 1000.0),
            ("-", False, 0.0),
        ):
            with self.subTest(value=value):
                self.assertEqual(self.parser._parse_decimal(value, dot_is_decimal), expected)


if __name__ == "__main__":
    unittest.main()
