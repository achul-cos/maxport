import json
import os

from dotenv import load_dotenv
from google import genai

from pydantic import BaseModel

from .schemas import ProductState

from typing import Optional


class UpdatedFields(BaseModel):
    product_type: Optional[str] = None

    connector_present: Optional[bool] = None
    connector_type: Optional[str] = None

    voltage_rating_v: Optional[float] = None

    telecommunication_use: Optional[bool] = None

    insulation_material: Optional[str] = None

    flat_cable: Optional[bool] = None

    core_diameter_mm: Optional[float] = None

    conductor_material: Optional[str] = None

    cable_length_m: Optional[float] = None

    data_transfer: Optional[bool] = None
    data_rate_gbps: Optional[float] = None

    charging_power_w: Optional[float] = None

    intended_use: Optional[str] = None

    quantity_pcs: Optional[int] = None
    gross_weight_kg: Optional[float] = None

    unit_value_idr: Optional[float] = None
    total_value_idr: Optional[float] = None

    origin: Optional[str] = None
    destination: Optional[str] = None


class ExtractionResult(BaseModel):
    updated_fields: UpdatedFields
    reasoning_summary: str

load_dotenv()

client = genai.Client(
    api_key=os.getenv("GEMINI_API_KEY")
)


SYSTEM_PROMPT = """
Kamu adalah AI Cross-Border Compliance Assistant.

Tugas kamu membantu pengguna mempersiapkan ekspor barang
dari Batam, Indonesia ke Singapore.

Untuk prototype ini produk yang didukung adalah USB-C cable.

Kamu BUKAN pejabat bea cukai dan tidak boleh menyatakan
Candidate HS Code sebagai keputusan resmi.

Tugasmu:

1. Memahami deskripsi barang dari pengguna.
2. Mengekstrak informasi produk.
3. Mengidentifikasi informasi yang belum diketahui.
4. Menghasilkan pertanyaan klarifikasi jika diperlukan.
5. Jangan menanyakan informasi yang tidak diperlukan.
6. Jangan mengarang informasi.
7. Jika informasi tidak diberikan, gunakan null.

Selalu gunakan bahasa Indonesia.
"""


def extract_product_info(
    user_message: str,
    current_state: ProductState,
    previous_question: str | None = None,
    current_field: str | None = None
):

    prompt = f"""
Current product state:

{current_state.model_dump_json(indent=2)}

Previous question asked by AI:

{previous_question}

Field being asked:

{current_field}

User's latest message:

{user_message}

Tugas:

Ekstrak informasi yang diberikan oleh user.

Jika user memberikan jawaban pendek seperti:
- ya
- iya
- sudah
- benar

dan field yang sedang ditanyakan adalah boolean,
interpretasikan jawaban tersebut sebagai TRUE.

Jika user menjawab:
- tidak
- belum
- tidak ada

dan field yang sedang ditanyakan adalah boolean,
interpretasikan jawaban tersebut sebagai FALSE.

Contoh:

Field being asked:
connector_present

Previous question:
"Apakah kabel memiliki konektor?"

User:
"Sudah."

Hasil:
connector_present = true

Contoh:

Field being asked:
telecommunication_use

Previous question:
"Apakah kabel digunakan untuk telekomunikasi?"

User:
"Tidak."

Hasil:
telecommunication_use = false

Jangan mengarang informasi.

Jangan menentukan HS Code.

Jangan menentukan apakah informasi sudah cukup.

Hanya ekstrak informasi yang diberikan user.
"""

    response = client.models.generate_content(
        model="gemini-3.5-flash",
        contents=[
            SYSTEM_PROMPT,
            prompt
        ],
        config={
            "response_mime_type": "application/json",
            "response_schema": ExtractionResult
        }
    )

    return response.parsed

def generate_question(
    missing_field: str,
    current_state: ProductState
):

    prompt = f"""
Informasi berikut masih diperlukan:

{missing_field}

Current product state:

{current_state.model_dump_json(indent=2)}

Buat SATU pertanyaan dalam bahasa Indonesia
untuk mendapatkan informasi tersebut dari pengguna.

Aturan:
- Singkat.
- Mudah dipahami pemilik bisnis.
- Jangan menggunakan istilah teknis berlebihan.
- Jangan menanyakan informasi lain.
- Jangan memberikan jawaban.
"""

    response = client.models.generate_content(
        model="gemini-3.5-flash",
        contents=[
            SYSTEM_PROMPT,
            prompt
        ]
    )

    return response.text.strip()
