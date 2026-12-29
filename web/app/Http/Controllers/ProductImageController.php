<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductImage;
use App\Services\Products\ProductImageProcessor;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Langkah 4 menambah produk: galeri gambar. Gambar boleh dikosongkan. */
class ProductImageController extends Controller
{
    public function edit(Request $request, Product $product): View|RedirectResponse
    {
        $this->ensureOwner($request, $product);

        return $product->readyForImages()
            ? view('products.images', ['product' => $product, 'images' => $product->images])
            : redirect()->to($product->resumeUrl());
    }

    public function store(Request $request, Product $product, ProductImageProcessor $processor): RedirectResponse
    {
        $this->ensureOwner($request, $product);
        if (! $product->readyForImages()) {
            return redirect()->to($product->resumeUrl());
        }

        $this->ensureRoom($product, count((array) $request->file('images')));
        $request->validate([
            'images' => ['required', 'array'],
            'images.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:'.Product::MAX_IMAGE_KB],
        ], [
            'images.required' => 'Please choose at least one image.',
            'images.*.mimes' => 'Image :position must be a JPG, PNG, or WebP file.',
            'images.*.max' => 'Image :position is larger than 10 MB.',
            'images.*.uploaded' => 'Image :position could not be uploaded. Please try again.',
        ]);

        // Semua diproses lebih dulu, jadi satu berkas rusak tidak menyisakan unggahan setengah jalan.
        $files = [];
        foreach (array_values($request->file('images')) as $i => $upload) {
            try {
                $files["products/{$product->id}/".Str::uuid().'.webp'] = $processor->toWebp($upload->getRealPath());
            } catch (RuntimeException $e) {
                throw ValidationException::withMessages(['images' => 'Image '.($i + 1).' '.$e->getMessage()]);
            }
        }

        try {
            foreach ($files as $path => $webp) {
                abort_unless($this->disk()->put($path, $webp), 500, 'Image upload failed.');
            }

            DB::transaction(function () use ($product, $files) {
                // Kunci baris produk agar dua unggahan bersamaan tidak melewati batas.
                Product::whereKey($product->id)->lockForUpdate()->first();
                $this->ensureRoom($product, count($files));
                $product->images()->createMany(array_map(fn ($path) => ['path' => $path], array_keys($files)));
            });
        } catch (Throwable $e) {
            $this->disk()->delete(array_keys($files));
            throw $e;
        }

        return redirect()->route('products.images', $product);
    }

    public function show(Request $request, Product $product, ProductImage $image): Response
    {
        $this->ensureOwner($request, $product);
        abort_unless($this->disk()->exists($image->path), 404);

        // Isi sebuah gambar tidak pernah berubah, jadi aman disimpan browser.
        return $this->disk()->response($image->path, null, ['Cache-Control' => 'private, max-age=604800']);
    }

    public function destroy(Request $request, Product $product, ProductImage $image): RedirectResponse
    {
        $this->ensureOwner($request, $product);

        $image->delete();
        $this->disk()->delete($image->path);

        return redirect()->route('products.images', $product);
    }

    /** Menyelesaikan alur Add Product. */
    public function finish(Request $request, Product $product): RedirectResponse
    {
        $this->ensureOwner($request, $product);
        if (! $product->readyForImages()) {
            return redirect()->to($product->resumeUrl());
        }

        $product->update(['status' => Product::COMPLETED, 'current_step' => 4]);

        return redirect()->route('products.show', $product)->with('success', 'Product added.');
    }

    private function ensureRoom(Product $product, int $adding): void
    {
        $room = Product::MAX_IMAGES - $product->images()->count();

        if ($adding > $room) {
            throw ValidationException::withMessages([
                'images' => 'A product can have up to '.Product::MAX_IMAGES.' images. You can add '.max(0, $room).' more.',
            ]);
        }
    }

    private function ensureOwner(Request $request, Product $product): void
    {
        abort_unless((int) $product->user_id === $request->user()->id, 404);
    }

    private function disk(): Filesystem
    {
        return Storage::disk(config('filesystems.documents_disk'));
    }
}
