import json
import os

from dotenv import load_dotenv
from google import genai

from .schemas import ProductState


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
    current_state: ProductState
):

    prompt = f"""
Current product state:

{current_state.model_dump_json(indent=2)}

User message:

{user_message}

Ekstrak informasi produk yang dapat diketahui
dari pesan user.

Kembalikan JSON dengan format:

{{
    "updated_fields": {{}},
    "missing_information": [],
    "reasoning_summary": ""
}}

Jangan mengisi field berdasarkan asumsi.
"""

    response = client.models.generate_content(
        model="gemini-3.5-flash",
        contents=[
            SYSTEM_PROMPT,
            prompt
        ],
        config={
            "response_mime_type": "application/json"
        }
    )

    return json.loads(response.text)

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
