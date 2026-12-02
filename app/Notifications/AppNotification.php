<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi operasional Ruang Obat.
 *
 * Satu kelas untuk seluruh kategori (approval, near_ed, in_transit) karena
 * payload-nya seragam; perbedaan kategori hanya memengaruhi preferensi dan
 * tampilan di klien. Copy disimpan sebagai *key* bahasa, bukan teks jadi,
 * supaya konsisten dengan aturan i18n dan guard LocalizationTest.
 */
final class AppNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<string, string|int>  $params
     */
    public function __construct(
        public readonly string $category,
        public readonly string $titleKey,
        public readonly string $bodyKey,
        public readonly array $params = [],
        public readonly ?string $url = null,
        public readonly string $level = 'info',
        public readonly ?string $subjectType = null,
        public readonly ?int $subjectId = null,
    ) {}

    /**
     * Kanal yang dipakai: database selalu; broadcast bila driver aktif dan
     * pengguna mengaktifkan preferensi kategori terkait.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if (config('broadcasting.default') !== 'null' && $this->wantsBroadcast($notifiable)) {
            $channels[] = 'broadcast';
        }

        return $channels;
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return $this->payload();
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->payload());
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return $this->payload();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'category' => $this->category,
            'title_key' => $this->titleKey,
            'body_key' => $this->bodyKey,
            'params' => $this->params,
            'url' => $this->url,
            'level' => $this->level,
            'subject_type' => $this->subjectType,
            'subject_id' => $this->subjectId,
        ];
    }

    private function wantsBroadcast(object $notifiable): bool
    {
        $preference = match ($this->category) {
            'near_ed' => 'notify_near_ed',
            'in_transit' => 'notify_in_transit',
            default => 'notify_approval',
        };

        return method_exists($notifiable, 'preference')
            ? (bool) $notifiable->preference($preference, true)
            : true;
    }
}
