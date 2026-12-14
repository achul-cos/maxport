"""Runnable sample for extracting a transcript from a document image."""

from __future__ import annotations

import argparse
from pathlib import Path
from typing import Optional, Sequence

DOCUMENT_TYPES = (
    "bill_of_lading",
    "commercial_invoice",
    "certificate_of_origin",
    "packing_list",
)


def build_parser() -> argparse.ArgumentParser:
    """Create the command-line argument parser."""
    parser = argparse.ArgumentParser(
        description="Run OCR on one document image and print its text transcript.",
    )
    parser.add_argument("image", type=Path, help="Path to the document image.")
    parser.add_argument(
        "--lang",
        default="eng",
        help="Tesseract language code (for example: eng, rus, aze, eng+rus).",
    )
    parser.add_argument(
        "--psm",
        type=int,
        default=6,
        help="Tesseract page segmentation mode (6 is recommended for tabular invoices).",
    )
    parser.add_argument(
        "--document-type",
        choices=DOCUMENT_TYPES,
        help="Skip classification and force a document type.",
    )
    parser.add_argument(
        "--json",
        action="store_true",
        help="Print the complete extraction result as JSON instead of only the transcript.",
    )
    return parser


def main(argv: Optional[Sequence[str]] = None) -> int:
    """Run the OCR sample and return a process exit code."""
    args = build_parser().parse_args(argv)

    try:
        from pytesseract import TesseractNotFoundError

        from .pipeline import OCRPipeline
        from .preprocessor import ImagePreprocessor
        from .schemas import DocumentType

        document_type = (
            DocumentType(args.document_type) if args.document_type else None
        )
        preprocessor = ImagePreprocessor(
            denoise_strength=0,
            binarize=False,
            deskew=False,
            enhance_contrast=False,
            scale_factor=2.0,
        )
        pipeline = OCRPipeline(
            lang=args.lang,
            psm=args.psm,
            preprocessor=preprocessor,
        )
        result = pipeline.process(args.image, document_type=document_type)
    except ImportError as exc:
        print(f"OCR failed: missing dependency '{exc.name}'. Install requirements.txt.")
        return 1
    except FileNotFoundError as exc:
        print(f"OCR failed: {exc}")
        return 1
    except TesseractNotFoundError:
        print(
            "OCR failed: Tesseract is not installed or is not on PATH. "
            "Install Tesseract OCR and try again."
        )
        return 1
    except (OSError, RuntimeError, ValueError) as exc:
        print(f"OCR failed: {exc}")
        return 1

    if args.json:
        print(result.model_dump_json(indent=2))
    elif result.raw_text:
        transcript = pipeline.parser.normalize_text(result.raw_text)
        print(transcript, end="" if transcript.endswith("\n") else "\n")
    else:
        print("No text could be extracted from the image.")

    return 0


if __name__ == "__main__":
    raise SystemExit(main())
