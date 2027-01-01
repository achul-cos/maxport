"""
FastAPI application for Trade Document OCR.

Endpoints:
    POST /extract       -- Extract fields from an uploaded image or PDF
    POST /extract/batch -- Batch extraction from multiple images or PDFs
    POST /classify      -- Classify document type
    GET  /health        -- Service health check
"""

from __future__ import annotations

import logging
import shutil
import tempfile
from pathlib import Path
from typing import Optional

from fastapi import APIRouter, File, UploadFile, HTTPException, Query
from fastapi.responses import JSONResponse

from .pipeline import OCRPipeline
from .document_classifier import DocumentClassifier
from .schemas import (
    DocumentType,
    ExtractionResult,
    ClassificationResult,
    HealthResponse,
)

logger = logging.getLogger(__name__)

router = APIRouter(prefix="/ocr", tags=["OCR"])

# Global pipeline instance (initialized on first request or startup)
_pipeline: Optional[OCRPipeline] = None


def get_pipeline() -> OCRPipeline:
    """Get or create the global OCR pipeline instance."""
    global _pipeline
    if _pipeline is None:
        from .preprocessor import ImagePreprocessor

        preprocessor = ImagePreprocessor(
            denoise_strength=0,
            binarize=False,
            deskew=False,
            enhance_contrast=False,
            scale_factor=2.0,
        )
        _pipeline = OCRPipeline(
            lang="eng+rus+aze",
            psm=6,
            preprocessor=preprocessor,
        )
    return _pipeline


def _save_upload_to_temp(upload: UploadFile) -> Path:
    """Save an uploaded file to a temporary path."""
    suffix = Path(upload.filename or "image.png").suffix
    with tempfile.NamedTemporaryFile(delete=False, suffix=suffix) as tmp:
        shutil.copyfileobj(upload.file, tmp)
        return Path(tmp.name)


def _extension(upload: UploadFile) -> str:
    return Path(upload.filename or "").suffix.lower()


def _validate_upload(upload: UploadFile) -> None:
    if upload.size is not None and upload.size > 20 * 1024 * 1024:
        raise HTTPException(status_code=413, detail="File exceeds the 20 MiB limit.")

    if _extension(upload) not in {".pdf", ".docx", ".jpg", ".jpeg", ".png", ".webp"}:
        raise HTTPException(
            status_code=400,
            detail="Unsupported file type. Use PDF, DOCX, JPG, JPEG, PNG, or WebP. Legacy DOC is not supported.",
        )


def _pdf_page_paths(pdf_path: Path, directory: Path, max_pages: int = 30) -> list[Path]:
    """Render PDF pages to PNG so the existing image OCR pipeline can process them."""
    try:
        import fitz
    except ImportError as exc:
        raise RuntimeError("PyMuPDF is required for PDF OCR.") from exc

    document = fitz.open(pdf_path)
    if document.page_count > max_pages:
        document.close()
        raise HTTPException(
            status_code=413,
            detail=f"PDF has more than {max_pages} pages.",
        )

    paths = []
    try:
        for page_number in range(document.page_count):
            page = document.load_page(page_number)
            pixmap = page.get_pixmap(matrix=fitz.Matrix(300 / 72, 300 / 72), alpha=False)
            if pixmap.width * pixmap.height > 24_000_000:
                raise HTTPException(
                    status_code=413,
                    detail="A PDF page exceeds the 24 megapixel limit.",
                )

            page_path = directory / f"page-{page_number + 1}.png"
            pixmap.save(str(page_path))
            paths.append(page_path)
    finally:
        document.close()

    return paths


def _merge_extraction_results(
    results: list[ExtractionResult],
    source_name: str,
) -> ExtractionResult:
    """Combine OCR results from all pages of one PDF."""
    if not results:
        return ExtractionResult(
            source_file=source_name,
            document_type=DocumentType.UNKNOWN,
            raw_text="",
            fields={},
            confidence=0.0,
            validation_errors=["PDF contained no readable pages."],
        )

    raw_parts = [result.raw_text.strip() for result in results if result.raw_text.strip()]
    fields: dict = {}
    validation_errors: list[str] = []

    for result in results:
        for key, value in result.fields.items():
            if value is None or value == "" or value == []:
                continue
            if key not in fields:
                fields[key] = value
            elif isinstance(fields[key], list) and isinstance(value, list):
                fields[key].extend(value)
        for error in result.validation_errors:
            if error not in validation_errors:
                validation_errors.append(error)

    ranked = [result for result in results if result.document_type != DocumentType.UNKNOWN]
    if ranked:
        selected = max(ranked, key=lambda result: result.confidence)
        document_type = selected.document_type
        confidence = selected.confidence
    else:
        document_type = DocumentType.UNKNOWN
        confidence = 0.0

    return ExtractionResult(
        source_file=source_name,
        document_type=document_type,
        raw_text="\n\n".join(raw_parts),
        fields=fields,
        confidence=confidence,
        validation_errors=validation_errors,
    )


def _extract_docx_text(docx_path: Path) -> str:
    """Read selectable text and tables directly from a DOCX file."""
    try:
        from docx import Document
    except ImportError as exc:
        raise RuntimeError("python-docx is required for DOCX text extraction.") from exc

    document = Document(str(docx_path))
    text_parts = []

    for paragraph in document.paragraphs:
        if paragraph.text.strip():
            text_parts.append(paragraph.text.strip())

    for table in document.tables:
        for row in table.rows:
            # Keep empty cells so columns stay aligned; merged cells repeat in row.cells.
            cells = []
            previous = None
            for cell in row.cells:
                if cell._tc is not previous:
                    cells.append(cell.text.strip().replace("|", "/"))
                previous = cell._tc
            if any(cells):
                text_parts.append(" | ".join(cells))

    return "\n".join(text_parts)


def _process_text(
    pipeline: OCRPipeline,
    text: str,
    source_name: str,
    document_type: Optional[DocumentType] = None,
) -> ExtractionResult:
    """Run classification, field parsing, and validation on selectable text."""
    if not text.strip():
        return ExtractionResult(
            source_file=source_name,
            document_type=DocumentType.UNKNOWN,
            raw_text="",
            fields={},
            confidence=0.0,
            validation_errors=["No selectable text could be extracted from the DOCX."],
        )

    if document_type is None:
        doc_type, confidence = pipeline.classifier.classify(text)
    else:
        doc_type = document_type
        confidence = 1.0

    fields = pipeline.parser.parse(text, doc_type)
    validation_errors = pipeline.validator.validate(fields, doc_type) if pipeline.validate else []

    return ExtractionResult(
        source_file=source_name,
        document_type=doc_type,
        raw_text=text,
        fields=fields,
        confidence=confidence,
        validation_errors=validation_errors,
    )


@router.post("/extract", response_model=ExtractionResult)
async def extract_fields(
    file: UploadFile = File(..., description="Document image or PDF to process."),
    document_type: Optional[str] = Query(
        None,
        description="Force document type (bill_of_lading, commercial_invoice, certificate_of_origin, packing_list).",
    ),
    lang: Optional[str] = Query(None, description="OCR language code (e.g., eng, rus, aze, eng+rus)."),
):
    """Extract structured fields from a single document image."""
    tmp_path = None
    page_directory = None
    try:
        _validate_upload(file)
        tmp_path = _save_upload_to_temp(file)

        pipeline = get_pipeline()
        if lang:
            pipeline.extractor.lang = pipeline.extractor._normalize_lang(lang)

        doc_type = None
        if document_type:
            try:
                doc_type = DocumentType(document_type)
            except ValueError:
                raise HTTPException(
                    status_code=400,
                    detail=f"Invalid document_type '{document_type}'. "
                    f"Valid values: {[dt.value for dt in DocumentType if dt != DocumentType.UNKNOWN]}",
                )

        if tmp_path.suffix.lower() == ".pdf":
            page_directory = Path(tempfile.mkdtemp())
            page_paths = _pdf_page_paths(tmp_path, page_directory)
            if not page_paths:
                raise HTTPException(status_code=400, detail="PDF contained no pages.")
            page_results = [
                pipeline.process(page_path, document_type=doc_type)
                for page_path in page_paths
            ]
            return _merge_extraction_results(page_results, file.filename or tmp_path.name)

        if tmp_path.suffix.lower() == ".docx":
            text = _extract_docx_text(tmp_path)
            return _process_text(
                pipeline,
                text,
                file.filename or tmp_path.name,
                document_type=doc_type,
            )

        return pipeline.process(tmp_path, document_type=doc_type)

    except FileNotFoundError as exc:
        raise HTTPException(status_code=400, detail=str(exc))
    except Exception as exc:
        logger.exception("Extraction failed")
        raise HTTPException(status_code=500, detail=f"Extraction failed: {exc}")
    finally:
        if tmp_path and tmp_path.exists():
            tmp_path.unlink()
        if page_directory and page_directory.exists():
            shutil.rmtree(page_directory, ignore_errors=True)


@router.post("/extract/batch", response_model=list[ExtractionResult])
async def extract_batch(
    files: list[UploadFile] = File(..., description="List of document images or PDFs to process."),
    document_type: Optional[str] = Query(None, description="Force document type for all files."),
):
    """Extract structured fields from multiple document images."""
    tmp_paths = []
    source_names = []
    temporary_directories = []
    try:
        if len(files) > 10:
            raise HTTPException(
                status_code=413,
                detail="Batch upload supports at most 10 files.",
            )

        for upload_file in files:
            _validate_upload(upload_file)
            tmp_paths.append(_save_upload_to_temp(upload_file))
            source_names.append(upload_file.filename or "uploaded-document")

        pipeline = get_pipeline()

        doc_type = None
        if document_type:
            try:
                doc_type = DocumentType(document_type)
            except ValueError:
                raise HTTPException(
                    status_code=400,
                    detail=f"Invalid document_type '{document_type}'.",
                )

        results = []
        for index, tmp_path in enumerate(tmp_paths):
            if tmp_path.suffix.lower() == ".pdf":
                page_directory = Path(tempfile.mkdtemp())
                temporary_directories.append(page_directory)
                page_paths = _pdf_page_paths(tmp_path, page_directory)
                page_results = [
                    pipeline.process(page_path, document_type=doc_type)
                    for page_path in page_paths
                ]
                results.append(
                    _merge_extraction_results(
                        page_results,
                        source_names[index],
                    )
                )
            elif tmp_path.suffix.lower() == ".docx":
                text = _extract_docx_text(tmp_path)
                results.append(
                    _process_text(
                        pipeline,
                        text,
                        source_names[index],
                        document_type=doc_type,
                    )
                )
            else:
                results.append(pipeline.process(tmp_path, document_type=doc_type))
        return results

    except Exception as exc:
        logger.exception("Batch extraction failed")
        raise HTTPException(status_code=500, detail=f"Batch extraction failed: {exc}")
    finally:
        for tmp_path in tmp_paths:
            if tmp_path.exists():
                tmp_path.unlink()
        for temporary_directory in temporary_directories:
            if temporary_directory.exists():
                shutil.rmtree(temporary_directory, ignore_errors=True)


@router.post("/classify", response_model=ClassificationResult)
async def classify_document(
    file: UploadFile = File(..., description="Document image or PDF to classify."),
):
    """Classify the type of a trade document image."""
    tmp_path = None
    page_directory = None
    try:
        _validate_upload(file)
        tmp_path = _save_upload_to_temp(file)

        pipeline = get_pipeline()

        inputs = [tmp_path]
        if tmp_path.suffix.lower() == ".pdf":
            page_directory = Path(tempfile.mkdtemp())
            inputs = _pdf_page_paths(tmp_path, page_directory)

        if tmp_path.suffix.lower() == ".docx":
            text = _extract_docx_text(tmp_path)
            if not text.strip():
                return ClassificationResult(
                    document_type=DocumentType.UNKNOWN,
                    confidence=0.0,
                    scores={},
                )
            doc_type, confidence = pipeline.classifier.classify(text)
            return ClassificationResult(
                document_type=doc_type,
                confidence=confidence,
                scores=pipeline.classifier.get_scores(text),
            )

        raw_parts = []
        for input_path in inputs:
            processed_image = pipeline.preprocessor.preprocess(str(input_path))
            raw_text = pipeline.extractor.extract_text(processed_image)
            if raw_text.strip():
                raw_parts.append(raw_text)

        combined_text = "\n\n".join(raw_parts)

        if not combined_text.strip():
            return ClassificationResult(
                document_type=DocumentType.UNKNOWN,
                confidence=0.0,
                scores={},
            )

        doc_type, confidence = pipeline.classifier.classify(combined_text)
        scores = pipeline.classifier.get_scores(combined_text)

        return ClassificationResult(
            document_type=doc_type,
            confidence=confidence,
            scores=scores,
        )

    except Exception as exc:
        logger.exception("Classification failed")
        raise HTTPException(status_code=500, detail=f"Classification failed: {exc}")
    finally:
        if tmp_path and tmp_path.exists():
            tmp_path.unlink()
        if page_directory and page_directory.exists():
            shutil.rmtree(page_directory, ignore_errors=True)


@router.get("/health", response_model=HealthResponse)
async def health_check():
    """Check service health and Tesseract availability."""
    tesseract_ok = False
    try:
        import pytesseract
        from .extractor import TextExtractor

        TextExtractor.configure_tesseract()
        pytesseract.get_tesseract_version()
        tesseract_ok = True
    except Exception:
        pass

    return HealthResponse(
        status="ok",
        version="0.1.0",
        tesseract_available=tesseract_ok,
    )