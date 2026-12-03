<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Drug;
use App\Models\StockLot;
use App\Services\Dashboard\DashboardSummary;
use App\Support\FacilityAccess;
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

        $ed = $request->string('ed')->toString();

        return view('pages.stock.index', [
            'summary' => (new DashboardSummary($request->user()))->build(),
            'canFilterFacility' => $this->canFilterFacility($request),
            'defaultEd' => in_array($ed, ['expired', 'near6', 'near12', 'ok'], true) ? $ed : '',
        ]);
    }

    /**
     * Filter fasilitas hanya untuk pengguna Dinas yang dapat membaca lebih dari
     * satu fasilitas (Admin Dinas). Gudang IFK, PKM, Pustu, dan RS tetap melihat
     * fasilitasnya sendiri tanpa filter (PRD §4.1).
     */
    private function canFilterFacility(Request $request): bool
    {
        $user = $request->user();

        if ($user->facility?->type !== 'DINKES') {
            return false;
        }

        return count((new FacilityAccess($user))->visibleFacilityIds()) > 1;
    }

    public function show(StockLot $stock_lot): View
    {
        $this->authorize('view', $stock_lot);

        return view('pages.stock.show', [
            'lotId' => (int) $stock_lot->getKey(),
        ]);
    }

    /**
     * Halaman detail stok per obat: rincian batch penyusun saldo satu obat.
     */
    public function showDrug(Request $request, Drug $drug): View
    {
        $this->authorize('viewAny', StockLot::class);

        return view('pages.stock.drug', [
            'drugId' => (int) $drug->getKey(),
            'canFilterFacility' => $this->canFilterFacility($request),
        ]);
    }
}
