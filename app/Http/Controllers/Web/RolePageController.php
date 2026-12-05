<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman Peran & Izin (Admin Dinas).
 */
class RolePageController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->can('role.read'), 403);

        return view('pages.administration.roles', [
            'canCreate' => $request->user()->can('role.create'),
            'canUpdate' => $request->user()->can('role.update'),
            'canDelete' => $request->user()->can('role.delete'),
        ]);
    }
}
