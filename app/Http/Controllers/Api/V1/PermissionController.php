<?php

namespace App\Http\Controllers\Api\V1;

use App\Support\PermissionCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Daftar permission existing (seeder), dikelompokkan per modul untuk matriks
 * assignment pada halaman Peran & Izin. Permission baru tidak dibuat dari UI.
 */
class PermissionController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('role.read'), 403);

        return $this->ok(['groups' => PermissionCatalog::groups()]);
    }
}
