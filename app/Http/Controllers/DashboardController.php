<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Ringkasan kesiapan ekspor milik pengguna.
     *
     * Angka masih nol karena modul Product Screening dan Document Preparation
     * belum ada; begitu tabelnya tersedia, query-nya tinggal masuk ke sini.
     */
    public function __invoke(): View
    {
        return view('dashboard', [
            'stats' => [
                'total' => 0,
                'pending' => 0,
                'approved' => 0,
            ],
            'activities' => [],
        ]);
    }
}
