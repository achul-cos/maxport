from pathlib import Path
from tempfile import TemporaryDirectory
from typing import Annotated, Literal

from fastapi import APIRouter, File, HTTPException, UploadFile
from PIL import Image, UnidentifiedImageError

from .extractor import TextExtractor
from .pipeline import OCRPipeline
from .schemas import ClassificationResult, DocumentType, ExtractionResult, HealthResponse

router = APIRouter(prefix="/ocr", tags=["OCR"])

OCRLanguage = Literal["eng", "ind", "eng+ind"]
DEFAULT_LANGUAGE = "eng+ind"
SUPPORTED_FORMATS = {"JPEG", "PNG", "WEBP"}
MAX_UPLOAD_BYTES = 20 * 1024 * 1024
MAX_IMAGE_PIXELS = 24_000_000
MAX_BATCH_FILES = 10


def _save_image(upload: UploadFile, path: Path) -> None:
    size = 0
    with path.open("wb") as target:
        while chunk := upload.file.read(1024 * 1024):
            size += len(chunk)
            if size > MAX_UPLOAD_BYTES:
                raise HTTPException(413, "Image must be 20 MiB or smaller.")
            target.write(chunk)

    try:
        with Image.open(path, formats=list(SUPPORTED_FORMATS)) as image:
            if image.width * image.height > MAX_IMAGE_PIXELS:
                raise HTTPException(413, "Image must be 24 megapixels or smaller.")
            image.verify()
    except Image.DecompressionBombError as exc:
        raise HTTPException(413, "Image must be 24 megapixels or smaller.") from exc
    except UnidentifiedImageError as exc:
        raise HTTPException(415, "Upload a JPEG, PNG, or WebP image.") from exc
    except (OSError, SyntaxError) as exc:
        raise HTTPException(422, "The image could not be read.") from exc


def _extract(
    upload: UploadFile,
    path: Path,
    pipeline: OCRPipeline,
    document_type: DocumentType | None,
) -> ExtractionResult:
    _save_image(upload, path)
    try:
        result = pipeline.process(path, document_type)
    except ValueError as exc:
        raise HTTPException(422, "The image could not be read.") from exc

    filename = Path((upload.filename or "document").replace("\\", "/")).name
    return result.model_copy(update={"source_file": filename})


@router.post("/extract", response_model=ExtractionResult)
def extract_fields(
    file: Annotated[UploadFile, File()],
    document_type: DocumentType | None = None,
    lang: OCRLanguage = DEFAULT_LANGUAGE,
) -> ExtractionResult:
    with TemporaryDirectory() as directory:
        return _extract(file, Path(directory) / "image", OCRPipeline(lang=lang), document_type)


@router.post("/extract/batch", response_model=list[ExtractionResult])
def extract_batch(
    files: Annotated[list[UploadFile], File(min_length=1, max_length=MAX_BATCH_FILES)],
    document_type: DocumentType | None = None,
    lang: OCRLanguage = DEFAULT_LANGUAGE,
) -> list[ExtractionResult]:
    pipeline = OCRPipeline(lang=lang)
    with TemporaryDirectory() as directory:
        return [
            _extract(file, Path(directory) / str(index), pipeline, document_type)
            for index, file in enumerate(files)
        ]


@router.post("/classify", response_model=ClassificationResult)
def classify_document(
    file: Annotated[UploadFile, File()],
    lang: OCRLanguage = DEFAULT_LANGUAGE,
) -> ClassificationResult:
    pipeline = OCRPipeline(lang=lang)
    with TemporaryDirectory() as directory:
        path = Path(directory) / "image"
        _save_image(file, path)
        try:
            image = pipeline.preprocessor.preprocess(str(path))
        except ValueError as exc:
            raise HTTPException(422, "The image could not be read.") from exc
        text = pipeline.extractor.extract_text(image)

    if not text.strip():
        return ClassificationResult(document_type=DocumentType.UNKNOWN, confidence=0.0)

    document_type, confidence = pipeline.classifier.classify(text)
    return ClassificationResult(
        document_type=document_type,
        confidence=confidence,
        scores=pipeline.classifier.get_scores(text),
    )


@router.get("/health", response_model=HealthResponse)
def health_check() -> HealthResponse:
    try:
        languages = TextExtractor().get_available_languages()
    except (OSError, RuntimeError) as exc:
        raise HTTPException(503, "Tesseract is unavailable.") from exc

    if not set(DEFAULT_LANGUAGE.split("+")).issubset(languages):
        raise HTTPException(503, "Tesseract language data is unavailable.")
    return HealthResponse(tesseract_available=True)
