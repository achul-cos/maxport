<?php

namespace App\Http\Controllers;

use App\Models\ProductExportCase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        // Dashboard berisi statistik ekspor; buyer diarahkan ke katalog.
        if ($request->user()->isBuyer()) {
            return redirect()->route('catalog.index');
        }

        $query = ProductExportCase::query()
            ->where('user_id', $request->user()->id);

        $latestCases = (clone $query)
            ->with('product.category')
            ->latest('updated_at')
            ->limit(5)
            ->get();

        return view('dashboard', [
            'stats' => [
                'total' => (clone $query)->count(),

                'pending' => (clone $query)
                    ->where('status', '!=', 'completed')
                    ->count(),

                'approved' => (clone $query)
                    ->where('status', 'completed')
                    ->whereIn(
                        'classification_result->status',
                        [
                            'candidate_found',
                            'candidate_unverified',
                        ]
                    )
                    ->count(),
            ],

            'activities' => $latestCases->map(
                function (ProductExportCase $case) {
                    $status = $case->classification_result['status']
                        ?? null;

                    return [
                        'case' => $case,

                        'name' => $case->product_name
                            ?: $case->product?->name
                            ?: 'Product',

                        'category' => $case->product?->category?->name
                            ?: 'Uncategorized',

                        'date' => $case->updated_at->format('d M Y'),

                        'status' => match (true) {
                            $case->status !== 'completed'
                                => 'Draft',

                            $status === 'candidate_found'
                                => 'HS Candidate Found',

                            $status === 'candidate_unverified'
                                => 'HS Candidate - Pending Verification',

                            default
                                => 'HS Review Required',
                        },

                        'tone' => match (true) {
                            $case->status !== 'completed'
                                => 'warning',

                            $status === 'candidate_found'
                                => 'success',

                            $status === 'candidate_unverified'
                                => 'warning',

                            default
                                => 'danger',
                        },

                        'url' => $case->status === 'completed'
                            ? route('products.result', $case->id)
                            : route('products.show', $case->id),
                    ];
                }
            ),
        ]);
    }
}
