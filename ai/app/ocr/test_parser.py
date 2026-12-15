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


if __name__ == "__main__":
    unittest.main()
