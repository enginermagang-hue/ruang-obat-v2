<?php

namespace App\Listeners;

use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Auth\Events\Login;

/**
 * Mencatat login web (session) ke profil user dan audit trail.
 *
 * Dipisahkan dari callback `Fortify::authenticateUsing()` karena Fortify
 * memanggil callback tersebut dua kali (cek 2FA lalu autentikasi), sehingga
 * efek samping harus digantung pada event Login yang hanya dipicu sekali.
 */
final class RecordUserLogin
{
    public function handle(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $user = $event->user;

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => request()->ip(),
        ])->save();

        AuditLogger::write('AUTH', 'login.success', $user, actor: $user);
    }
}
