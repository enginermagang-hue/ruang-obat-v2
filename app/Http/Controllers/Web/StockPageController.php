<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\StockLot;
use App\Services\Dashboard\DashboardSummary;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman Blade stok. Data daftar & detail tetap diambil dari `/api/v1`
 * lewat Axios; controller hanya menjaga otorisasi sebelum halaman dirender.
 */
class StockPageController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', StockLot::class);

        return view('pages.stock.index', [
            'summary' => (new DashboardSummary($request->user()))->build(),
        ]);
    }

    public function show(StockLot $stock_lot): View
    {
        $this->authorize('view', $stock_lot);

        return view('pages.stock.show', [
            'lotId' => (int) $stock_lot->getKey(),
        ]);
    }
}
