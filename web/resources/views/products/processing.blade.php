@extends('products.layout')

@section('step', '5')
@section('page_title', 'HS Classification')
@section('subtitle', 'The system checks your product specifications against available classification rules. The result is a candidate HS Code.')

@section('content')
<div class="card" style="text-align:center;padding:45px 25px">
    <h2>Product Classification</h2>

    <p class="sub">
        Classification is based on the product's technical characteristics and specifications.
    </p>

    <div
        style="width:122px;height:122px;border:6px solid #d8e8fd;border-radius:50%;display:grid;place-items:center;margin:26px auto;background:#eff6ff;color:#0b59c0;font-weight:900;font-size:19px"
    >
        RULE
    </div>

    <h3>Ready to Classify Your Product</h3>

    <p class="sub">
        The classification process will start automatically.
        If it does not start, click the button below.
    </p>

    <div
        class="warning"
        style="max-width:650px;margin:0 auto 25px;text-align:left"
    >
        The generated HS Code is a preliminary candidate and
        must be verified against official customs regulations
        before it is used in export documents.
    </div>

    <form
        id="classification-form"
        method="post"
        action="{{ route('products.classify', $exportCase->id) }}"
    >
        @csrf

        <button class="btn btn-primary" type="submit">
            Start Classification →
        </button>
    </form>

    <div class="actions">
        <a
            href="{{ route('products.shipment', $exportCase->id) }}"
            class="btn btn-secondary"
        >
            ← Back
        </a>
    </div>
</div>

@push('scripts')
<script>
(() => {
    const form = document.getElementById('classification-form');

    if (!form) return;

    const button = form.querySelector('button');

    if (button) {
        button.disabled = true;
        button.textContent = 'Processing classification...';
    }

    form.requestSubmit();
})();
</script>
@endpush
@endsection
