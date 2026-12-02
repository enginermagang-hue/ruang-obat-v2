<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

/**
 * API notifikasi pengguna aktif. Sumber kebenaran = tabel `notifications`
 * (kanal database); broadcast Reverb hanya push real-time.
 */
class NotificationController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        /** @var Builder<DatabaseNotification> $query */
        $query = $user->notifications()
            ->when($request->boolean('unread_only'), fn (Builder $q) => $q->whereNull('read_at'));

        $paginator = $query->paginate($this->perPage($request));

        $paginator->setCollection(
            $paginator->getCollection()->map(fn (DatabaseNotification $notification): array => $this->transform($notification)),
        );

        return $this->paginated($paginator);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return $this->ok(['count' => $request->user()->unreadNotifications()->count()]);
    }

    public function read(Request $request, string $notification): JsonResponse
    {
        $record = $this->resolveOwned($request->user(), $notification);

        if ($record->read_at === null) {
            $record->markAsRead();
        }

        return $this->ok($this->transform($record->fresh()));
    }

    public function readAll(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return $this->ok(['count' => 0]);
    }

    private function resolveOwned(User $user, string $id): DatabaseNotification
    {
        $record = $user->notifications()->whereKey($id)->first();

        abort_if($record === null, 404, 'Notifikasi tidak ditemukan.');

        return $record;
    }

    /**
     * @return array<string, mixed>
     */
    private function transform(DatabaseNotification $notification): array
    {
        $data = $notification->data;
        $params = $data['params'] ?? [];

        return [
            'id' => $notification->id,
            'category' => $data['category'] ?? 'approval',
            'title' => __($data['title_key'] ?? 'notifications.generic.title', $params),
            'body' => __($data['body_key'] ?? 'notifications.generic.body', $params),
            'url' => $data['url'] ?? null,
            'level' => $data['level'] ?? 'info',
            'read' => $notification->read_at !== null,
            'created_at' => $notification->created_at?->toIso8601String(),
        ];
    }
}
