<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

final class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    private ?UserRole $newRole = null;

    public function getTitle(): string
    {
        return 'Criar Utilizador';
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()
            ->label('Criar')
            ->icon('heroicon-m-check');
    }

    protected function getCancelFormAction(): Action
    {
        return parent::getCancelFormAction()
            ->label('Cancelar')
            ->color('rubor');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->newRole = UserRole::tryFrom((string) ($data['role'] ?? '')) ?? UserRole::Leitor;
        unset($data['role']);

        return $data;
    }

    protected function afterCreate(): void
    {
        $record = $this->getRecord();

        if ($record instanceof User) {
            $record->forceFill([
                'role' => $this->newRole ?? UserRole::Leitor,
                'email_verified_at' => now(),
            ])->saveQuietly();
        }
    }

    /**
     * @return array<string, string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            UserResource::getUrl('index') => 'Utilizadores',
            'Criar Utilizador',
        ];
    }
}
