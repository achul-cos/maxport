"""
Document field parser: regex + heuristic extraction for trade document fields.

Extracts invoice numbers, dates, parties (shipper/consignee/seller/buyer),
monetary amounts, HS codes, weights, and other domain-specific fields from
raw OCR text.
"""

from __future__ import annotations

import re
import logging
from pathlib import Path
from typing import Any, Optional

import yaml

from .schemas import DocumentType

logger = logging.getLogger(__name__)

DEFAULT_RULES_PATH = Path(__file__).parent.parent.parent / "config" / "extraction_rules.yaml"


class DocumentFieldParser:
    """Parses structured fields from raw OCR text using regex patterns and heuristics."""

    def __init__(self, rules_path: Optional[str] = None):
        """
        Initialize the parser with extraction rules.

        Args:
            rules_path: Path to the YAML extraction rules file.
        """
        rules_file = Path(rules_path) if rules_path else DEFAULT_RULES_PATH
        self.rules = self._load_rules(rules_file)

    @staticmethod
    def _load_rules(rules_path: Path) -> dict:
        """Load extraction rules from YAML file."""
        if not rules_path.exists():
            logger.warning("Rules file not found at %s, using empty rules", rules_path)
            return {}
        with open(rules_path, "r", encoding="utf-8") as f:
            return yaml.safe_load(f) or {}

    def parse(self, text: str, doc_type: DocumentType) -> dict[str, Any]:
        """
        Parse fields from raw text based on document type.

        Args:
            text: Raw OCR text.
            doc_type: Classified document type.

        Returns:
            Dictionary of extracted field name -> value mappings.
        """
        text = self.normalize_text(text)
        fields: dict[str, Any] = {}

        # Common fields across all document types
        fields.update(self._extract_dates(text))
        fields.update(self._extract_amounts(text))
        fields.update(self._extract_hs_codes(text))
        fields.update(self._extract_countries(text))

        # Type-specific extraction
        if doc_type == DocumentType.COMMERCIAL_INVOICE:
            fields.update(self._extract_invoice_fields(text))
        elif doc_type == DocumentType.BILL_OF_LADING:
            fields.update(self._extract_bol_fields(text))
        elif doc_type == DocumentType.CERTIFICATE_OF_ORIGIN:
            fields.update(self._extract_coo_fields(text))
        elif doc_type == DocumentType.PACKING_LIST:
            fields.update(self._extract_packing_list_fields(text))

        # Apply custom regex rules from YAML
        fields.update(self._apply_custom_rules(text, doc_type))

        return fields

    @staticmethod
    def normalize_text(text: str) -> str:
        """Correct misread field labels. Document values are never rewritten."""
        normalized = text
        replacements = {
            "invotce": "invoice",
            "linvotce": "invoice",
            "pransport": "transport",
            "vehicte": "vehicle",
            "dateof": "date of",
        }
        for wrong, right in replacements.items():
            normalized = re.sub(
                rf"\b{wrong}\b",
                right,
                normalized,
                flags=re.IGNORECASE,
            )

        return normalized

    def _extract_dates(self, text: str) -> dict[str, Any]:
        """Extract date fields from text."""
        dates = []
        # ISO format: 2023-01-15
        iso_pattern = re.compile(r"\b(\d{4}-\d{2}-\d{2})\b")
        dates.extend(iso_pattern.findall(text))

        # Common formats: 15/01/2023, 01/15/2023, 15.01.2023
        slash_pattern = re.compile(r"\b(\d{1,2}[/\.]\d{1,2}[/\.]\d{4})\b")
        dates.extend(slash_pattern.findall(text))

        # Written format: January 15, 2023 / 15 January 2023
        month_names = (
            r"(?:January|February|March|April|May|June|July|August|September|"
            r"October|November|December|Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)"
        )
        written_pattern = re.compile(
            rf"\b({month_names}\s+\d{{1,2}},?\s+\d{{4}}|\d{{1,2}}\s+{month_names}\s+\d{{4}})\b",
            re.IGNORECASE,
        )
        dates.extend(written_pattern.findall(text))

        result = {}
        if dates:
            result["dates"] = dates
            result["date"] = dates[0]  # Primary date is the first found
        return result

    def _extract_amounts(self, text: str) -> dict[str, Any]:
        """Extract monetary amounts and currency codes."""
        amounts = []

        # Currency symbol + amount: $1,234.56 or EUR 1234.56
        currency_pattern = re.compile(
            r"(?:USD|EUR|GBP|AZN|RUB|TRY|\$|€|£)\s*(\d{1,3}(?:[,\s]\d{3})*(?:\.\d{2})?)"
        )
        for match in currency_pattern.finditer(text):
            amounts.append(match.group(0).strip())

        # Amount + currency: 1,234.56 USD
        amount_currency_pattern = re.compile(
            r"(\d{1,3}(?:[,\s]\d{3})*(?:\.\d{2})?)\s*(?:USD|EUR|GBP|AZN|RUB|TRY)"
        )
        for match in amount_currency_pattern.finditer(text):
            amounts.append(match.group(0).strip())

        # Total/amount keywords
        total_pattern = re.compile(
            r"(?:total|amount|sum|value)[:\s]*[^\d]*(\d{1,3}(?:[,\s]\d{3})*(?:\.\d{2})?)",
            re.IGNORECASE,
        )
        for match in total_pattern.finditer(text):
            amounts.append(match.group(1).strip())

        result = {}
        if amounts:
            result["amounts"] = list(set(amounts))
            result["total_amount"] = amounts[0]
        return result

    def _extract_hs_codes(self, text: str) -> dict[str, Any]:
        """Extract HS (Harmonized System) codes."""
        # HS codes are 6-10 digit codes, often with dots: 8471.30.0100
        hs_pattern = re.compile(
            r"\b(\d{4}(?:\.\d{2}(?:\.\d{2,4})?)?)\b"
        )

        # Filter: look for context clues near the code
        hs_context = re.compile(
            r"(?:HS|H\.S\.|tariff|commodity|code|heading)[:\s#]*(\d{4}(?:\.\d{2}(?:\.\d{2,4})?)?)",
            re.IGNORECASE,
        )

        codes = []
        for match in hs_context.finditer(text):
            codes.append(match.group(1))

        # Fallback: standalone 6+ digit patterns that look like HS codes
        if not codes:
            for match in hs_pattern.finditer(text):
                code = match.group(1)
                if len(code.replace(".", "")) >= 6:
                    codes.append(code)

        result = {}
        if codes:
            result["hs_codes"] = list(set(codes))
        return result

    def _extract_countries(self, text: str) -> dict[str, Any]:
        """Extract country codes and names."""
        # Only accept real two-letter codes in explicit trade-document fields.
        country_context = re.compile(
            r"(?:country\s*of\s*origin|origin\s*country|country\s*code|"
            r"place\s*of\s*supply|destination\s*country|country\s*of\s*destination)"
            r"\s*(?:[:|]\s*)?\b([A-Z]{2})\b",
            re.IGNORECASE,
        )
        codes = [
            match.group(1).upper()
            for match in country_context.finditer(text)
            if len(match.group(1)) == 2
        ]

        country_names = {
            "indonesia": "ID",
            "germany": "DE",
            "singapore": "SG",
            "india": "IN",
            "united states": "US",
            "united kingdom": "GB",
        }
        lowered = text.lower()
        for name, code in country_names.items():
            if re.search(rf"\b{re.escape(name)}\b", lowered):
                if re.search(
                    rf"(?:country|origin|destination|place\s*of\s*supply)"
                    rf"[^\n|]{{0,40}}{re.escape(name)}",
                    lowered,
                    re.IGNORECASE,
                ):
                    codes.append(code)

        result = {}
        if codes:
            result["country_codes"] = list(set(codes))
        return result

    def _extract_invoice_fields(self, text: str) -> dict[str, Any]:
        """Extract fields specific to commercial invoices."""
        fields: dict[str, Any] = {}

        fields.update(self._extract_invoice_table_fields(text))

        invoice_match = re.search(
            r"(?:invoice\s*(?:no\.?|number|num|nr)|invoice\s*no\.?)"
            r"\s*(?:[:|]\s*)+([A-Za-z0-9][A-Za-z0-9._/-]*(?:\s+\d{1,4})?)",
            text,
            re.IGNORECASE,
        )
        if invoice_match:
            fields["invoice_number"] = invoice_match.group(1).strip()

        for field_name, pattern in (
            ("invoice_date", r"invoice\s*date\s*(?:[:|\[]\s*)*(\d{1,2}\s+[A-Za-z]+\s+\d{4})"),
            ("invoice_date", r"invoice\s*date\s*(?:[:|]\s*)*(\d{4}-\d{2}-\d{2})"),
            ("date_of_supply", r"date\s*of\s*supply\s*[:|]?\s*(\d{1,2}\s+[A-Za-z]+\s+\d{4})"),
            ("transport_mode", r"transport\s*mode\s*[:|]?\s*(?:[_|]\s*)*(By\s*Road|[A-Za-z ]{3,20})"),
            ("place_of_supply", r"place\s*of\s*supply\s*[:|]?\s*(?:[|]\s*)*([^\n|]{2,80})"),
        ):
            match = re.search(pattern, text, re.IGNORECASE)
            if match:
                fields[field_name] = match.group(1).strip()

        table_fields = (
            ("currency", r"(?:^|\||\n)\s*currency\s*(?:[:|]\s*)?([A-Z]{3})"),
            ("unit_price", r"(?:^|\||\n)\s*(?:unit\s*price|price\s*per\s*unit)\s*(?:[:|]\s*)?([\d,.]+)"),
            ("hs_code", r"(?:^|\||\n)\s*(?:hs\s*code|h\.s\.\s*code)\s*(?:[:|]\s*)?(\d{4}(?:[.\s-]?\d{2}(?:[.\s-]?\d{2,4})?)?)"),
        )
        for field_name, pattern in table_fields:
            if field_name in fields:
                continue
            match = re.search(pattern, text, re.IGNORECASE | re.MULTILINE)
            if match:
                value = match.group(1).strip(" |")
                if field_name in {"quantity", "unit_price"}:
                    fields[field_name] = self._parse_decimal(value)
                else:
                    fields[field_name] = value

        line_item_match = re.search(
            r"(?m)^\s*(\d+)\s*\|\s*([^|]+)\|\s*"
            r"(\d{4}(?:\.\d{2})+(?:\.\d{2,4})?)\s*\|\s*"
            r"([^|]+)\|\s*([\d,.]+)\s*\|\s*([^|]+)\|\s*"
            r"([\d,.]+)\s*\|\s*([\d,.]+)\s*$",
            text,
            re.IGNORECASE,
        )
        if line_item_match and not fields.get("line_items"):
            fields["line_items"] = [{
                "item_number": int(line_item_match.group(1)),
                "description": line_item_match.group(2).strip(),
                "hs_code": line_item_match.group(3).strip(),
                "country_of_origin": line_item_match.group(4).strip(),
                "quantity": self._parse_decimal(line_item_match.group(5)),
                "unit": line_item_match.group(6).strip(),
                "unit_price": self._parse_decimal(line_item_match.group(7)),
                "total": self._parse_decimal(line_item_match.group(8)),
            }]
            fields["hs_code"] = line_item_match.group(3).strip()
            fields["hs_codes"] = [line_item_match.group(3).strip()]
            fields["quantity"] = self._parse_decimal(line_item_match.group(5))
            fields["unit"] = line_item_match.group(6).strip()
            fields["unit_price"] = self._parse_decimal(line_item_match.group(7))
            fields["product_description"] = line_item_match.group(2).strip()
            fields["country_of_origin"] = line_item_match.group(4).strip()

        fields.update(self._extract_invoice_parties(text))
        fields.update(self._extract_trade_terms(text))

        vehicle_match = re.search(
            r"vehicle\s*(?:number|numbers)\s*[:|]?\s*(?:\|)?\s*([A-Za-z0-9 -]{2,30})",
            text,
            re.IGNORECASE,
        )
        if vehicle_match:
            fields["vehicle_number"] = vehicle_match.group(1).strip()

        reverse_match = re.search(
            r"reverse\s*charge\s*\(Y/N\)\s*[:|]?\s*(?:[I1]?N|[Y])",
            text,
            re.IGNORECASE,
        )
        if reverse_match:
            fields["reverse_charge"] = "N" if "N" in reverse_match.group(0).upper() else "Y"

        party_row = re.search(
            r"bill\s*to\s*ship\s*to\s*\n\s*(.+)",
            text,
            re.IGNORECASE,
        )
        if party_row:
            party_line = party_row.group(1).strip()
            party_match = re.match(
                r"^(.+?\b(?:INC|LLC|LTD|CORP|CO)\.?)(\s+[A-Z][A-Za-z0-9]*"
                r"(?:\s+[A-Z][A-Za-z0-9]*)*)$",
                party_line,
                re.IGNORECASE,
            )
            if party_match:
                fields["seller"] = {
                    "name": party_match.group(1).strip(" ."),
                    "address": "",
                }
                fields["buyer"] = {
                    "name": party_match.group(2).strip(),
                    "address": "",
                }

        address_row = re.search(
            r"(?m)^(.+?)(\s+\d+\s+CFS.+)$",
            text,
            re.IGNORECASE,
        )
        if address_row:
            if "seller" in fields:
                fields["seller"]["address"] = address_row.group(1).strip()
            if "buyer" in fields:
                fields["buyer"]["address"] = address_row.group(2).strip()

        line_items = [] if fields.get("line_items") else self._extract_invoice_line_items(text)
        if line_items:
            fields["line_items"] = line_items
            fields["hs_codes"] = [
                item["hs_code"] for item in line_items if item.get("hs_code")
            ]

        for field_name, pattern in (
            ("total_amount_before_tax", r"total\s*amount\s*before\s*tax\s*[:|]?\s*([\d,.]+)"),
            ("freight_insurance", r"freight\s*&\s*insurance\s*[:|]?\s*([\d,.]+)"),
            ("total_amount_after_tax", r"total\s*amount\s*after\s*tax\s*[:|]?\s*([\d,.]+)"),
            ("subtotal", r"(?:^|\||\n)\s*subtotal\s*(?:[:|]\s*)?([\d,.]+)"),
            ("grand_total", r"(?:^|\||\n)\s*(?:grand\s*total|total\s*amount\s*after\s*tax)\s*(?:[:|]\s*)?([\d,.]+)"),
        ):
            match = re.search(pattern, text, re.IGNORECASE)
            if match:
                fields[field_name] = self._parse_decimal(match.group(1))

        amount_words = re.search(
            r"(Rupees\s+[A-Za-z\s]+Only)",
            text,
            re.IGNORECASE,
        )
        if amount_words:
            fields["amount_in_words"] = amount_words.group(1).strip()

        payment_match = re.search(r"(100%\s*Advance)", text, re.IGNORECASE)
        if payment_match and "payment_terms" not in fields:
            fields["payment_terms"] = payment_match.group(1).strip()

        if "total_amount_after_tax" in fields:
            fields["total_amount"] = fields["total_amount_after_tax"]
        elif "grand_total" in fields:
            fields["total_amount"] = fields["grand_total"]

        # Weights
        weight_pattern = re.compile(
            r"(?:gross\s*weight|net\s*weight|weight)[:\s]*([\d.,]+)\s*(?:kg|KG|kgs|tons?|MT)",
            re.IGNORECASE,
        )
        weights = []
        for match in weight_pattern.finditer(text):
            weights.append(match.group(0).strip())
        if weights:
            fields["weights"] = weights

        return fields

    @staticmethod
    def _parse_decimal(value: str, dot_is_decimal: bool = False) -> float:
        """
        Parse a printed number using either "1,234.50" or "1.234,50" notation.

        A lone "20.000" is read as twenty thousand (Indonesian notation) unless
        dot_is_decimal says the document uses a dot for decimals.
        """
        cleaned = re.sub(r"[^\d.,]", "", str(value)).strip(".,")
        if not cleaned:
            return 0.0

        if "," in cleaned and "." in cleaned:
            decimal = "." if cleaned.rfind(".") > cleaned.rfind(",") else ","
        elif "," in cleaned:
            decimal = "," if len(cleaned.rsplit(",", 1)[1]) in (1, 2) else ""
        elif re.fullmatch(r"\d{1,3}(?:\.\d{3})+", cleaned) and not dot_is_decimal:
            decimal = ""
        else:
            decimal = "."

        whole, fraction = cleaned, ""
        if decimal and decimal in cleaned:
            whole, fraction = cleaned.rsplit(decimal, 1)
        return float(f"{re.sub(r'[.,]', '', whole)}.{fraction or 0}")

    def _extract_invoice_table_fields(self, text: str) -> dict[str, Any]:
        """Extract key/value pairs and line items from DOCX table rows."""
        fields: dict[str, Any] = {}
        lines = [line.strip() for line in text.splitlines() if line.strip()]

        for line in lines:
            if "|" not in line:
                continue

            cells = [cell.strip() for cell in line.split("|")]
            for index, cell in enumerate(cells[:-1]):
                label = re.sub(r"[\s:_]+", " ", cell).strip().lower()
                value = cells[index + 1].strip()

                if label in {"invoice no", "invoice no.", "invoice number"}:
                    fields["invoice_number"] = value
                elif label in {"invoice date"}:
                    fields["invoice_date"] = value
                elif label in {"currency"}:
                    fields["currency"] = value.upper()
                elif label in {"grand total", "total amount after tax"}:
                    fields["grand_total"] = self._parse_decimal(value)
                elif label in {"subtotal"}:
                    fields["subtotal"] = self._parse_decimal(value)
                elif label in {"discount"}:
                    fields["discount"] = self._parse_decimal(value)
                elif label in {"additional charges"}:
                    fields["additional_charges"] = self._parse_decimal(value)
                elif label in {"reference no", "reference no.", "reference number"}:
                    if value not in {"", "-"}:
                        fields["reference_number"] = value
                elif label in {"freight"}:
                    fields["freight"] = self._parse_decimal(value)
                elif label in {"insurance"}:
                    fields["insurance"] = self._parse_decimal(value)

        header_index = None
        header_cells: list[str] = []
        for index, line in enumerate(lines):
            if "|" not in line:
                continue
            cells = [cell.strip() for cell in line.split("|")]
            normalized = [re.sub(r"\s+", " ", cell).strip().lower() for cell in cells]
            if (
                "description of goods" in normalized
                and "hs code" in normalized
                and "qty" in normalized
                and "unit price" in normalized
            ):
                header_index = index
                header_cells = normalized
                break

        if header_index is not None:
            items: list[dict[str, Any]] = []
            for cells in self._table_rows(lines[header_index + 1:], len(header_cells)):
                def column(name: str) -> str:
                    for column_index, header in enumerate(header_cells):
                        if header == name and column_index < len(cells):
                            value = cells[column_index].strip()
                            return "" if value == "-" else value
                    return ""

                item_number = column("no.")
                if not item_number:
                    item_number = column("no")
                description = column("description of goods")
                hs_code = column("hs code")
                origin = column("origin")
                quantity = column("qty")
                unit = column("unit")
                unit_price = column("unit price")
                amount = column("amount")

                if not description and not hs_code:
                    continue

                # Keep an unusual code as printed so validation can report it.
                # The generator marks an unverified candidate with "*".
                hs_code = re.sub(r"[\s*-]", "", hs_code)
                name, _, details = description.partition("\n")
                dot_is_decimal = any(
                    re.search(r"\.\d{2}$", price) for price in (unit_price, amount)
                )

                item: dict[str, Any] = {
                    "item_number": int(item_number) if item_number.isdigit() else len(items) + 1,
                    "name": name.strip(),
                    "description": " ".join(details.split()) or name.strip(),
                    "hs_code": hs_code,
                    "country_of_origin": origin,
                    "quantity": self._parse_decimal(quantity, dot_is_decimal)
                    if re.search(r"\d", quantity) else None,
                    "unit": unit,
                    "unit_price": self._parse_decimal(unit_price)
                    if re.search(r"\d", unit_price) else None,
                    "total": self._parse_decimal(amount)
                    if re.search(r"\d", amount) else None,
                }
                items.append(item)

            if items:
                fields["line_items"] = items
                fields["hs_codes"] = [
                    item["hs_code"] for item in items if item.get("hs_code")
                ]
                first = items[0]
                fields["product_name"] = first["name"]
                fields["product_description"] = first["description"]
                fields["hs_code"] = first["hs_code"]
                fields["country_of_origin"] = first["country_of_origin"]
                fields["quantity"] = first["quantity"]
                fields["unit"] = first["unit"]
                fields["unit_price"] = first["unit_price"]

        return fields

    @staticmethod
    def _table_rows(lines: list[str], column_count: int) -> list[list[str]]:
        """Rebuild goods rows whose cells contain line breaks, up to the totals."""
        rows: list[list[str]] = []
        pending = ""
        for line in lines:
            if re.match(
                r"(?:subtotal|discount|additional\s*charges|freight|insurance|grand\s*total)\s*\|",
                line,
                re.IGNORECASE,
            ):
                break
            pending = f"{pending}\n{line}" if pending else line
            if pending.count("|") >= column_count - 1:
                rows.append([cell.strip() for cell in pending.split("|")])
                pending = ""
        if pending.count("|") >= 4:
            rows.append([cell.strip() for cell in pending.split("|")])
        return rows

    def _extract_invoice_parties(self, text: str) -> dict[str, Any]:
        """Extract seller, buyer and consignee from the two-column party table."""
        fields: dict[str, Any] = {}
        lines = [line.strip() for line in text.splitlines() if line.strip()]
        next_section = re.compile(
            r"(?:consignee|trade\s*terms)\s*(?:\||$)|no\.?\s*\||subtotal\b", re.IGNORECASE
        )
        for heading, left_key, right_key in (
            (r"exporter\s*\(seller\)\s*\|\s*buyer\s*/?\s*importer$", "seller", "buyer"),
            (r"consignee\s*\|\s*trade\s*terms$", "consignee", None),
        ):
            start = next(
                (i for i, line in enumerate(lines) if re.match(heading, line, re.IGNORECASE)),
                None,
            )
            if start is None:
                continue
            block = []
            for line in lines[start + 1:]:
                if next_section.match(line):
                    break
                block.append(line)
            left, _, right = "\n".join(block).partition("|")
            for key, value in ((left_key, left), (right_key, right)):
                party = self._parse_party(value) if key else None
                if party:
                    fields[key] = party

        consignee = fields.get("consignee")
        if consignee and consignee["name"].lower() == "same as buyer" and "buyer" in fields:
            fields["consignee"] = dict(fields["buyer"])
        return fields

    @staticmethod
    def _parse_party(text: str) -> Optional[dict[str, str]]:
        """Split a party cell into name, address and labelled contact details."""
        plain: list[str] = []
        labelled: dict[str, str] = {}
        for line in (line.strip() for line in text.splitlines()):
            if line in {"", "-"}:
                continue
            match = re.match(r"(email|phone|nib|npwp)\s*:\s*(.*)$", line, re.IGNORECASE)
            if not match:
                plain.append(line)
            elif match.group(2) not in {"", "-"}:
                labelled[match.group(1).lower()] = match.group(2)
        if not plain and not labelled:
            return None
        return {
            "name": plain[0] if plain else "",
            "address": ", ".join(plain[1:]),
            **labelled,
        }

    @staticmethod
    def _extract_trade_terms(text: str) -> dict[str, Any]:
        """Extract labelled trade terms. A "-" placeholder counts as missing."""
        fields: dict[str, Any] = {}
        for key, label in (
            ("incoterms", "incoterms"),
            ("payment_method", "payment method"),
            ("payment_terms", "payment terms"),
            ("port_of_loading", "port of loading"),
            ("port_of_destination", "port of destination"),
        ):
            match = re.search(
                rf"(?:^|\|)[ \t]*{label}[ \t]*:[ \t]*([^\n|]+)",
                text,
                re.IGNORECASE | re.MULTILINE,
            )
            if match and match.group(1).strip() != "-":
                fields[key] = match.group(1).strip()

        term = re.match(
            r"(EXW|FCA|CPT|CIP|DAP|DPU|DDP|FAS|FOB|CFR|CIF)\b\s*(.*)$",
            fields.get("incoterms", ""),
            re.IGNORECASE,
        )
        if term:
            fields["incoterms"] = term.group(1).upper()
            if term.group(2) not in {"", "-"}:
                fields["named_place"] = term.group(2)
        return fields

    def _extract_invoice_line_items(self, text: str) -> list[dict[str, Any]]:
        """Extract tabular invoice line items from PSM 6 OCR text."""
        pattern = re.compile(
            r"(?m)^\s*(?:\|[_\s]*)?"
            r"(?:(\d)\s*(?:\||\])\s*)?"
            r"(.*?)\s+(?:\[|_)*(\d{8,9})\s*(?:\||\])\s*"
            r"(\d+)\s*(?:\||\])\s*[_\s]*([\d,.]+)"
            r"[^0-9\n]*([\d,.]+)(?P<rest>[^\n]*)",
            re.IGNORECASE,
        )
        items = []
        for index, match in enumerate(pattern.finditer(text), start=1):
            rest_numbers = re.findall(r"\d+(?:\.\d+)?", match.group("rest"))
            total = (
                self._parse_decimal(rest_numbers[-1])
                if rest_numbers
                else self._parse_decimal(match.group(6))
            )
            items.append(
                {
                    "item_number": int(match.group(1) or index),
                    "description": match.group(2).strip(" |_"),
                    "hs_code": match.group(3),
                    "quantity": int(match.group(4)),
                    "unit_price": self._parse_decimal(match.group(5)),
                    "taxable_value": self._parse_decimal(match.group(6)),
                    "total": total,
                }
            )
        return items

    def _extract_bol_fields(self, text: str) -> dict[str, Any]:
        """Extract fields specific to bills of lading."""
        fields: dict[str, Any] = {}

        # B/L number
        bl_pattern = re.compile(
            r"(?:b/?l|bill\s*of\s*lading)[.\s#:]*(?:no|number|num|nr)?[.\s#:]*([A-Za-z0-9\-/]+)",
            re.IGNORECASE,
        )
        match = bl_pattern.search(text)
        if match:
            fields["bl_number"] = match.group(1).strip()

        # Vessel name
        vessel_pattern = re.compile(
            r"(?:vessel|ship|carrier)[:\s]*([^\n]{3,60})", re.IGNORECASE
        )
        match = vessel_pattern.search(text)
        if match:
            fields["vessel"] = match.group(1).strip()

        # Port of loading
        pol_pattern = re.compile(
            r"(?:port\s*of\s*loading|loading\s*port|POL)[:\s]*([^\n]{3,60})", re.IGNORECASE
        )
        match = pol_pattern.search(text)
        if match:
            fields["port_of_loading"] = match.group(1).strip()

        # Port of discharge
        pod_pattern = re.compile(
            r"(?:port\s*of\s*discharge|discharge\s*port|POD)[:\s]*([^\n]{3,60})", re.IGNORECASE
        )
        match = pod_pattern.search(text)
        if match:
            fields["port_of_discharge"] = match.group(1).strip()

        # Container numbers (e.g., MSKU1234567)
        container_pattern = re.compile(r"\b([A-Z]{4}\d{7})\b")
        containers = container_pattern.findall(text)
        if containers:
            fields["container_numbers"] = list(set(containers))

        # Shipper
        shipper_pattern = re.compile(
            r"(?:shipper|consignor)[:\s]*([^\n]{5,80})", re.IGNORECASE
        )
        match = shipper_pattern.search(text)
        if match:
            fields["shipper"] = match.group(1).strip()

        # Consignee
        consignee_pattern = re.compile(
            r"(?:consignee)[:\s]*([^\n]{5,80})", re.IGNORECASE
        )
        match = consignee_pattern.search(text)
        if match:
            fields["consignee"] = match.group(1).strip()

        return fields

    def _extract_coo_fields(self, text: str) -> dict[str, Any]:
        """Extract fields specific to certificates of origin."""
        fields: dict[str, Any] = {}

        # Certificate number
        cert_pattern = re.compile(
            r"(?:certificate|cert)[.\s#:]*(?:no|number|num|nr)?[.\s#:]*([A-Za-z0-9\-/]+)",
            re.IGNORECASE,
        )
        match = cert_pattern.search(text)
        if match:
            fields["certificate_number"] = match.group(1).strip()

        # Country of origin
        origin_pattern = re.compile(
            r"(?:country\s*of\s*origin|origin)[:\s]*([^\n]{2,60})", re.IGNORECASE
        )
        match = origin_pattern.search(text)
        if match:
            fields["country_of_origin"] = match.group(1).strip()

        # Manufacturer
        manufacturer_pattern = re.compile(
            r"(?:manufacturer|producer)[:\s]*([^\n]{5,80})", re.IGNORECASE
        )
        match = manufacturer_pattern.search(text)
        if match:
            fields["manufacturer"] = match.group(1).strip()

        # Certifying authority
        authority_pattern = re.compile(
            r"(?:certif(?:ying|ied)\s*(?:by|authority)|chamber\s*of\s*commerce|authority)[:\s]*([^\n]{5,80})",
            re.IGNORECASE,
        )
        match = authority_pattern.search(text)
        if match:
            fields["certifying_authority"] = match.group(1).strip()

        return fields

    def _extract_packing_list_fields(self, text: str) -> dict[str, Any]:
        """Extract fields specific to packing lists."""
        fields: dict[str, Any] = {}

        # Package count
        package_pattern = re.compile(
            r"(?:packages?|cartons?|boxes?|pieces?|pcs)[:\s]*(\d+)", re.IGNORECASE
        )
        match = package_pattern.search(text)
        if match:
            fields["package_count"] = int(match.group(1))

        # Gross weight
        gross_pattern = re.compile(
            r"(?:gross\s*weight|G\.?W\.?)[:\s]*([\d.,]+)\s*(?:kg|KG|kgs|MT)?",
            re.IGNORECASE,
        )
        match = gross_pattern.search(text)
        if match:
            fields["gross_weight"] = match.group(1).strip()

        # Net weight
        net_pattern = re.compile(
            r"(?:net\s*weight|N\.?W\.?)[:\s]*([\d.,]+)\s*(?:kg|KG|kgs|MT)?",
            re.IGNORECASE,
        )
        match = net_pattern.search(text)
        if match:
            fields["net_weight"] = match.group(1).strip()

        # Dimensions
        dim_pattern = re.compile(
            r"(\d+(?:\.\d+)?)\s*[xX×]\s*(\d+(?:\.\d+)?)\s*[xX×]\s*(\d+(?:\.\d+)?)\s*(?:cm|mm|m)?"
        )
        dimensions = []
        for match in dim_pattern.finditer(text):
            dimensions.append(match.group(0).strip())
        if dimensions:
            fields["dimensions"] = dimensions

        return fields

    def _apply_custom_rules(self, text: str, doc_type: DocumentType) -> dict[str, Any]:
        """Apply custom regex rules from the YAML configuration."""
        fields: dict[str, Any] = {}

        type_key = doc_type.value
        doc_rules = self.rules.get("document_types", {}).get(type_key, {})
        custom_fields = doc_rules.get("fields", {})

        for field_name, field_config in custom_fields.items():
            patterns = field_config.get("patterns", [])
            for pattern_str in patterns:
                try:
                    match = re.search(pattern_str, text, re.IGNORECASE)
                    if match:
                        fields[field_name] = match.group(1).strip() if match.groups() else match.group(0).strip()
                        break
                except re.error as exc:
                    logger.warning("Invalid regex pattern for %s: %s", field_name, exc)

        return fields