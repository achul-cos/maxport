from app.ai import extract_product_info, generate_question
from app.schemas import ProductState
from app.classifier import determine_missing_information


def main():
  state = ProductState()

  print("=" * 60)
  print("USB-C EXPORT COMPLIANCE AI")
  print("=" * 60)
  print("Ketik 'exit' untuk keluar.\n")

  while True:
    user_message = input("YOU: ")

    if user_message.lower() == "exit":
        break

    # 1. Gemini membaca pesan user
    result = extract_product_info(
        user_message,
        state
    )

    print("\nAI EXTRACTION:")
    print(result)

    # 2. Update product state
    updated_fields = result.get(
        "updated_fields",
        {}
    )

    for field, value in updated_fields.items():

        if hasattr(state, field):
            setattr(
                state,
                field,
                value
            )

    # 3. Rule engine menentukan informasi yang kurang
    missing = determine_missing_information(
        state
    )

    print("\nCURRENT PRODUCT STATE:")
    print(
        state.model_dump_json(
            indent=2
        )
    )

    if missing:

      next_question = generate_question(
          missing[0],
          state
      )

      print("\nAI:")
      print(next_question)

    else:

      print("\nAI:")
      print(
          "Informasi produk yang diperlukan "
          "sudah cukup untuk tahap klasifikasi."
      )

    print("\n" + "-" * 60)


if __name__ == "__main__":
  main()
