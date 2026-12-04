<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\SettingsPreferencesRequest;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman pengaturan pribadi: preferensi notifikasi, tampilan, sesi aktif.
 * Kata sandi & 2FA ditangani endpoint Fortify (`/user/password`, `/user/two-factor-*`).
 */
class SettingsPageController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $sessions = $user->tokens()
            ->orderByDesc('last_used_at')
            ->orderByDesc('created_at')
            ->get(['id', 'name', 'last_used_at', 'created_at', 'expires_at'])
            ->map(fn ($token): array => [
                'id' => $token->id,
                'name' => $token->name,
                'last_used_at' => $token->last_used_at?->toIso8601String(),
                'created_at' => $token->created_at?->toIso8601String(),
                'expires_at' => $token->expires_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        return view('pages.settings.index', [
            'preferences' => $user->resolvedPreferences(),
            'twoFactorEnabled' => $user->hasTwoFactorEnabled(),
            'twoFactorRequired' => $user->requiresTwoFactor(),
            'sessions' => $sessions,
            'mailConfigured' => config('mail.default') !== 'log',
        ]);
    }

    public function updateNotifications(SettingsPreferencesRequest $request): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->safe()->only(['notify_near_ed', 'notify_in_transit', 'notify_approval', 'notify_email']);

        return $this->persist($request, $user, $data, 'user.notifications_updated', 'notifications-saved');
    }

    public function updateAppearance(SettingsPreferencesRequest $request): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->safe()->only(['rows_per_page', 'table_density', 'reduce_motion', 'content_width', 'menu_layout']);

        return $this->persist($request, $user, $data, 'user.appearance_updated', 'appearance-saved');
    }

    public function logoutOtherDevices(Request $request): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $revoked = $user->tokens()->delete();

        AuditLogger::write('AUTH', 'user.sessions_revoked', $user, null, ['revoked' => $revoked], actor: $user);

        if ($request->expectsJson()) {
            return response()->json(['data' => ['revoked' => $revoked]]);
        }

        return back()->with('status', 'sessions-revoked');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function persist(Request $request, User $user, array $data, string $event, string $status): JsonResponse|RedirectResponse
    {
        $before = $user->preferences ?? [];
        $user->setPreferences($data);

        AuditLogger::write('MASTER', $event, $user, $before, $user->preferences ?? [], actor: $user);

        if ($request->expectsJson()) {
            return response()->json(['data' => $user->resolvedPreferences()]);
        }

        return back()->with('status', $status);
    }
}
