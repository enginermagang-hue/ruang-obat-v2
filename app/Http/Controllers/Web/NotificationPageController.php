<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman notifikasi pengguna. Daftar & aksi diambil dari `/api/v1/notifications`;
 * controller hanya menjaga autentikasi dan menyiapkan hitungan awal.
 */
class NotificationPageController extends Controller
{
    public function index(Request $request): View
    {
        return view('pages.notifications.index', [
            'unreadCount' => $request->user()->unreadNotifications()->count(),
        ]);
    }
}
