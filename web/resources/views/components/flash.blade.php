{{-- Pesan hasil aksi dan kesalahan di halaman yang bukan formulir. --}}
@if (session('success'))
    <p class="rounded-lg bg-success-50 px-4 py-3 text-sm font-medium text-success-700" role="status">{{ session('success') }}</p>
@endif
@if ($errors->any())
    <ul class="rounded-lg bg-danger-100 px-4 py-3 text-sm text-danger-700" role="alert">
        @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
@endif
