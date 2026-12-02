<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use App\Services\Storage\AttachmentStore;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Halaman profil pribadi: kelola foto, nama, email, telepon, dan jabatan.
 * Hanya mengelola akun milik pengguna yang sedang login.
 */
class ProfilePageController extends Controller
{
    public function edit(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('pages.profile.edit', [
            'user' => $user,
            'facility' => $user->facility,
            'roleNames' => $user->getRoleNames(),
            'avatarUrl' => $user->avatarUrl(),
        ]);
    }

    public function update(ProfileUpdateRequest $request): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();

        $before = [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'job_title' => $user->job_title,
        ];

        $user->forceFill([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'job_title' => $data['job_title'] ?? null,
        ])->save();

        AuditLogger::write('MASTER', 'user.profile_updated', $user, $before, [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'job_title' => $user->job_title,
        ], actor: $user);

        if ($request->expectsJson()) {
            return response()->json(['data' => $this->payload($user)]);
        }

        return back()->with('status', 'profile-updated');
    }

    public function avatar(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        /** @var User $user */
        $user = $request->user();
        /** @var UploadedFile $file */
        $file = $request->file('avatar');

        $previous = $user->avatar_path;
        $path = AttachmentStore::put($file, 'avatars/'.$user->getKey());

        try {
            DB::transaction(function () use ($user, $path): void {
                $user->forceFill(['avatar_path' => $path])->save();
                AuditLogger::write('MASTER', 'user.avatar_updated', $user, null, ['avatar_path' => $path], actor: $user);
            });
        } catch (\Throwable $e) {
            AttachmentStore::delete($path);
            throw $e;
        }

        if ($previous !== null && $previous !== $path) {
            AttachmentStore::delete($previous);
        }

        if ($request->expectsJson()) {
            return response()->json(['data' => $this->payload($user)]);
        }

        return back()->with('status', 'avatar-updated');
    }

    public function removeAvatar(Request $request): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $previous = $user->avatar_path;

        $user->forceFill(['avatar_path' => null])->save();
        AuditLogger::write('MASTER', 'user.avatar_removed', $user, ['avatar_path' => $previous], null, actor: $user);

        AttachmentStore::delete($previous);

        if ($request->expectsJson()) {
            return response()->json(['data' => $this->payload($user)]);
        }

        return back()->with('status', 'avatar-removed');
    }

    public function avatarFile(Request $request): StreamedResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $extension = pathinfo((string) $user->avatar_path, PATHINFO_EXTENSION);
        $filename = 'avatar-'.$user->getKey().($extension !== '' ? '.'.$extension : '');

        $response = AttachmentStore::download($user->avatar_path, $filename);

        if ($response === null) {
            return response()->json(['message' => __('profile.avatar.missing')], 404);
        }

        return $response;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(User $user): array
    {
        return [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'job_title' => $user->job_title,
            'avatar_url' => $user->avatarUrl(),
        ];
    }
}
