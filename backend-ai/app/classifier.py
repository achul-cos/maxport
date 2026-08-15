from .schemas import ProductState


def determine_missing_information(
    state: ProductState
):

    missing = []

    if state.product_type is None:
        missing.append("product_type")

    if state.connector_present is None:
        missing.append("connector_present")

    if state.connector_present is True:

        if state.connector_type is None:
            missing.append("connector_type")

        if state.voltage_rating_v is None:
            missing.append("voltage_rating_v")

    if (
        state.voltage_rating_v is not None
        and state.voltage_rating_v <= 80
    ):

        if state.telecommunication_use is None:
            missing.append("telecommunication_use")

    if (
        state.telecommunication_use is True
    ):

        if state.insulation_material is None:
            missing.append("insulation_material")

    return missing