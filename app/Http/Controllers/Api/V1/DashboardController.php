<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\Dashboard\DashboardSummary;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Ringkasan dashboard yang sudah difilter per izin & fasilitas pengguna.
 */
class DashboardController extends ApiController
{
    public function summary(Request $request): JsonResponse
    {
        $summary = (new DashboardSummary($request->user()))->build();

        return $this->ok($summary);
    }
}
