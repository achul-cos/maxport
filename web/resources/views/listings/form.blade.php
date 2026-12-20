<x-app-layout>
    <x-slot:title>{{ $listing->exists ? 'Edit product' : 'Upload product' }}</x-slot:title>

    <x-card :title="$listing->exists ? 'Edit product' : 'Upload product'">
        @if ($errors->any())
            <ul class="mb-4 text-sm text-danger-600">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <form method="POST" enctype="multipart/form-data" class="space-y-4 text-sm"
              action="{{ $listing->exists ? route('listings.update', $listing) : route('listings.store') }}">
            @csrf
            @if ($listing->exists) @method('PUT') @endif

            <label class="block font-semibold">Product name
                <input name="name" required maxlength="255" value="{{ old('name', $listing->name) }}" class="mt-1 w-full rounded-lg border-line">
            </label>
            <label class="block font-semibold">Description
                <textarea name="description" required rows="5" maxlength="5000" class="mt-1 w-full rounded-lg border-line">{{ old('description', $listing->description) }}</textarea>
            </label>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block font-semibold">HS Code (optional)
                    <input name="hs_code" maxlength="12" placeholder="8544.42" value="{{ old('hs_code', $listing->hs_code) }}" class="mt-1 w-full rounded-lg border-line">
                </label>
                <label class="block font-semibold">Exporter location (optional)
                    <input name="location" maxlength="255" placeholder="Batam, Indonesia" value="{{ old('location', $listing->location) }}" class="mt-1 w-full rounded-lg border-line">
                </label>
            </div>
            <div class="grid gap-4 sm:grid-cols-3">
                <label class="block font-semibold">Price (USD, optional)
                    <input name="price" type="number" step="0.01" min="0" value="{{ old('price', $listing->price) }}" class="mt-1 w-full rounded-lg border-line">
                </label>
                <label class="block font-semibold">Minimum order (optional)
                    <input name="moq" type="number" min="1" value="{{ old('moq', $listing->moq) }}" class="mt-1 w-full rounded-lg border-line">
                </label>
                <label class="block font-semibold">Unit
                    <input name="unit" required maxlength="30" value="{{ old('unit', $listing->unit) }}" class="mt-1 w-full rounded-lg border-line">
                </label>
            </div>
            <label class="block font-semibold">Photo (JPG, PNG, WebP, max 2 MB)
                <input name="image" type="file" accept="image/jpeg,image/png,image/webp" class="mt-1 block">
            </label>

            <button class="btn-primary">{{ $listing->exists ? 'Save changes' : 'Publish product' }}</button>
        </form>
    </x-card>
</x-app-layout>
