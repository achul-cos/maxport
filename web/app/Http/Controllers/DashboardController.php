<?php

namespace App\Http\Controllers;

use App\Models\ExportDocument;
use App\Models\Product;
use App\Services\Documents\DocumentDefinitions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        // Dashboard berisi produk eksportir; buyer diarahkan ke pesan.
        if ($user->isBuyer()) {
            return redirect()->route('messages.index');
        }

        $products = fn () => $user->products();

        return view('dashboard', [
            'stats' => [
                'total' => $products()->count(),
                'classified' => $products()->where('status', Product::COMPLETED)->whereNotNull('hs_code')->count(),
                'documents' => ExportDocument::where('user_id', $user->id)->where('status', 'generated')->count(),
            ],
            'recentProducts' => $products()->with(['type.category', 'coverImage'])->latest('updated_at')->limit(6)->get(),
            'drafts' => $products()->where('status', Product::DRAFT)->latest('updated_at')->limit(3)->get(),
            'reviews' => $products()->needsHsReview()->latest('updated_at')->limit(3)->get(),
            'profileComplete' => (bool) $user->exporterProfile?->isComplete(),
            'categories' => $products()->with('type.category')->get(['id', 'product_type_id'])
                ->countBy(fn (Product $product) => $product->type?->category?->name ?? 'Uncategorized')
                ->sortDesc(),
            'documents' => ExportDocument::with('product')->where('user_id', $user->id)->latest('updated_at')->limit(4)->get(),
            'documentTypes' => DocumentDefinitions::all(),
        ]);
    }
}
