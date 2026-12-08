<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Últimas notificações da conta que abriu o painel. Nunca consulta as
 * notificações de outra pessoa.
 */
final class RecentNotifications extends Widget
{
    protected static ?int $sort = 3;

    protected string $view = 'filament.widgets.recent-notifications';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isAdmin();
    }

    /**
     * @return array{notifications: array<int, array{title: string, body: string|null, at: string|null}>}
     */
    protected function getViewData(): array
    {
        $user = $this->user();

        if ($user === null) {
            return ['notifications' => []];
        }

        $notifications = DatabaseNotification::query()
            ->where('notifiable_type', $user->getMorphClass())
            ->where('notifiable_id', $user->getKey())
            ->latest()
            ->limit(5)
            ->get()
            ->map(function (DatabaseNotification $notification): array {
                $data = is_array($notification->data) ? $notification->data : [];

                return [
                    'title' => is_string($data['title'] ?? null) ? $data['title'] : 'Notificação',
                    'body' => is_string($data['body'] ?? null) ? $data['body'] : null,
                    'at' => $notification->created_at?->diffForHumans(),
                ];
            })
            ->all();

        return ['notifications' => $notifications];
    }

    private function user(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }
}
