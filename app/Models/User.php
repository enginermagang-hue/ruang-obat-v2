<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * Tabel `users` = bawaan Laravel + Fortify + migrasi `add_profile_fields_to_users_table`.
 * `password` tetap NOT NULL (keputusan 2026-11-30): akun break-glass wajib punya hash.
 *
 * @property array<string, mixed>|null $preferences
 */
#[Fillable([
    'name',
    'email',
    'password',
    'phone',
    'job_title',
    'avatar_path',
    'preferences',
    'facility_id',
    'google_id',
    'is_whitelisted',
    'status',
    'risk_role',
    'last_login_at',
    'last_login_ip',
])]
#[Hidden([
    'password',
    'remember_token',
    'two_factor_secret',
    'two_factor_recovery_codes',
])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted',
            'is_whitelisted' => 'boolean',
            'last_login_at' => 'datetime',
            'preferences' => 'array',
        ];
    }

    /**
     * Preferensi tampilan & notifikasi default. Kolom `preferences` menyimpan
     * override per pengguna; nilai default dipakai saat key belum ada.
     *
     * @return array<string, mixed>
     */
    public static function defaultPreferences(): array
    {
        return [
            'notify_near_ed' => true,
            'notify_in_transit' => true,
            'notify_approval' => true,
            'notify_email' => false,
            'rows_per_page' => 20,
            'table_density' => 'comfortable',
            'reduce_motion' => false,
            'content_width' => 'maxwidth',
            'menu_layout' => 'sidebar',
        ];
    }

    /**
     * Baca satu preferensi dengan fallback ke default.
     */
    public function preference(string $key, mixed $default = null): mixed
    {
        $preferences = $this->preferences ?? [];

        if (array_key_exists($key, $preferences)) {
            return $preferences[$key];
        }

        return $default ?? self::defaultPreferences()[$key] ?? null;
    }

    /**
     * Preferensi yang sudah digabung dengan default (default di bawah, override di atas).
     *
     * @return array<string, mixed>
     */
    public function resolvedPreferences(): array
    {
        return array_merge(self::defaultPreferences(), $this->preferences ?? []);
    }

    /**
     * Gabungkan preferensi baru tanpa menghapus key lain.
     *
     * @param  array<string, mixed>  $values
     */
    public function setPreferences(array $values): void
    {
        $this->preferences = array_merge($this->preferences ?? [], $values);
        $this->save();
    }

    public function avatarUrl(): ?string
    {
        return $this->avatar_path !== null && $this->avatar_path !== ''
            ? route('profile.avatar')
            : null;
    }

    /**
     * @return BelongsTo<Facility, $this>
     */
    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class, 'facility_id');
    }

    /**
     * 2FA wajib untuk peran sensitif (FR-02); opsional untuk operator.
     */
    public function requiresTwoFactor(): bool
    {
        return $this->risk_role === 'SENSITIVE';
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null;
    }
}
