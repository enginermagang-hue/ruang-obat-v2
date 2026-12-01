<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

/**
 * Halaman manajemen pengguna (Admin Dinas).
 */
class UserPageController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        return view('pages.administration.users', [
            'canManage' => $request->user()->can('create', User::class),
            'canDelete' => $request->user()->can('delete', new User),
            'facilities' => Facility::query()
                ->orderBy('name')
                ->get(['id', 'code', 'name']),
            'roles' => Role::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
