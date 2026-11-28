@extends('products.layout')

@section('page_title', 'Classification History')
@section('subtitle', 'View your saved product classifications.')

@section('content')
<div class="card">
    <h2>Product Classification History</h2>

    @if($cases->isEmpty())
        <p class="sub">No classification history yet.</p>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>HS Code</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($cases as $case)
                        @php
                            $r = $case->classification_result ?? [];

                            $code = $r['hs_code_8_candidate']
                                ?? $r['hs_code_8']
                                ?? null;

                            $hasHs = is_string($code)
                                && preg_match('/^[0-9]{8}$/', $code);

                            $finished =
                                $case->status === 'completed'
                                && $hasHs;
                        @endphp

                        <tr>
                            <td>
                                <strong>
                                    {{
                                        $case->product_name
                                            ?: ($case->product->name ?? 'Product')
                                    }}
                                </strong>
                            </td>

                            <td>
                                {{ $case->product?->category?->name ?? '—' }}
                            </td>

                            <td>
                                {{
                                    $hasHs
                                        ? substr($code, 0, 4) . '.' . substr($code, 4, 2) . '.' . substr($code, 6, 2)
                                        : '—'
                                }}
                            </td>

                            <td>
                                <span class="pill {{ $finished ? 'ok' : 'muted' }}">
                                    {{ $finished ? 'Completed' : 'Draft' }}
                                </span>
                            </td>

                            <td>
                                {{ $case->updated_at->format('d/m/Y H:i') }}
                            </td>

                            <td>
                                <a
                                    style="color:#135bc7;font-weight:700"
                                    href="{{ $finished ? route('products.result', $case->id) : route('products.show', $case->id) }}"
                                >
                                    Open
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="margin-top:18px">
            {{ $cases->links() }}
        </div>
    @endif

    <div class="actions">
        <span></span>

        <a
            class="btn btn-primary"
            href="{{ route('products.create') }}"
        >
            + New Classification
        </a>
    </div>
</div>
@endsection
