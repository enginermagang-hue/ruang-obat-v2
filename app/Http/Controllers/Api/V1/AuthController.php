<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends ApiController
{
    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::query()->where('email', $data['email'])->first();

        if ($user === null || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Kredensial tidak sesuai.'], 401);
        }

        if (! $user->is_whitelisted || $user->status !== 'active') {
            return response()->json(['message' => 'Akun belum aktif atau belum di-whitelist.'], 403);
        }

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        AuditLogger::write('AUTH', 'login.success', $user, actor: $user);

        $token = $user->createToken($data['device_name'] ?? 'api')->plainTextToken;

        return $this->ok([
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in_minutes' => (int) config('sanctum.expiration'),
            'user' => $this->profile($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $user?->currentAccessToken()?->delete();

        if ($user !== null) {
            AuditLogger::write('AUTH', 'logout', $user);
        }

        return $this->ok(['message' => 'Token dicabut.']);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return $this->ok($this->profile($user));
    }

    /**
     * @return array<string, mixed>
     */
    private function profile(User $user): array
    {
        $user->loadMissing(['facility', 'roles']);

        return [
            'id' => $user->getKey(),
            'name' => $user->name,
            'email' => $user->email,
            'status' => $user->status,
            'risk_role' => $user->risk_role,
            'two_factor_required' => $user->requiresTwoFactor(),
            'two_factor_enabled' => $user->hasTwoFactorEnabled(),
            'facility' => $user->facility === null ? null : [
                'id' => $user->facility->getKey(),
                'code' => $user->facility->code,
                'name' => $user->facility->name,
                'type' => $user->facility->type,
            ],
            'roles' => $user->roles->pluck('name')->values()->all(),
            'permissions' => $user->getAllPermissions()->pluck('name')->sort()->values()->all(),
        ];
    }
}
