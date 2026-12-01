<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman audit trail read-only.
 */
class AuditPageController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', AuditLog::class);

        return view('pages.administration.audit-index');
    }

    public function show(Request $request, AuditLog $audit_log): View
    {
        $this->authorize('view', $audit_log);

        $audit_log->load(['user:id,name,email', 'facility:id,code,name']);

        return view('pages.administration.audit-show', [
            'log' => $audit_log,
        ]);
    }
}
