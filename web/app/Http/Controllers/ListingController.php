<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ListingController extends Controller
{
    public function catalog(Request $request): View
    {
        $search = trim($request->string('q')->toString());

        $listings = Listing::with('exporter')
            ->when($search !== '', fn ($query) => $query->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($search).'%']))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('catalog.index', compact('listings', 'search'));
    }

    public function show(Listing $listing): View
    {
        return view('catalog.show', ['listing' => $listing->load('exporter')]);
    }

    public function image(Listing $listing): Response
    {
        abort_unless($listing->image_path && $this->disk()->exists($listing->image_path), 404);

        return $this->disk()->response($listing->image_path);
    }

    public function mine(Request $request): View
    {
        $listings = Listing::where('user_id', $request->user()->id)->latest()->paginate(12);

        return view('listings.index', compact('listings'));
    }

    public function create(): View
    {
        return view('listings.form', ['listing' => new Listing(['unit' => 'pcs'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $listing = new Listing($this->validated($request));
        $listing->user_id = $request->user()->id;
        $listing->save();

        return redirect()->route('catalog.show', $listing)->with('status', 'Product published.');
    }

    public function edit(Request $request, Listing $listing): View
    {
        $this->ensureOwner($request, $listing);

        return view('listings.form', compact('listing'));
    }

    public function update(Request $request, Listing $listing): RedirectResponse
    {
        $this->ensureOwner($request, $listing);

        $oldImage = $listing->image_path;
        $listing->update($this->validated($request));

        if ($oldImage && $oldImage !== $listing->image_path) {
            $this->disk()->delete($oldImage);
        }

        return redirect()->route('catalog.show', $listing)->with('status', 'Product updated.');
    }

    public function destroy(Request $request, Listing $listing): RedirectResponse
    {
        $this->ensureOwner($request, $listing);

        if ($listing->image_path) {
            $this->disk()->delete($listing->image_path);
        }
        $listing->delete();

        return redirect()->route('listings.index')->with('status', 'Product removed.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'hs_code' => ['nullable', 'regex:/^\d{4}(\.?\d{2}){0,2}$/'],
            'location' => ['nullable', 'string', 'max:255'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'moq' => ['nullable', 'integer', 'min:1', 'max:1000000000'],
            'unit' => ['required', 'string', 'max:30'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('image')) {
            $path = $this->disk()->putFile('listings', $request->file('image'));
            abort_if($path === false, 500, 'Image upload failed.');
            $data['image_path'] = $path;
        }
        unset($data['image']);

        return $data;
    }

    private function ensureOwner(Request $request, Listing $listing): void
    {
        abort_unless((int) $listing->user_id === $request->user()->id, 403);
    }

    private function disk()
    {
        return Storage::disk(config('filesystems.documents_disk'));
    }
}
