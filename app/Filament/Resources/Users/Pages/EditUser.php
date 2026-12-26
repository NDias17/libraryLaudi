<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;

final class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    private ?UserRole $newRole = null;

    public function getTitle(): string
    {
        $record = $this->getRecord();

        return $record instanceof User ? $record->name : 'Editar Utilizador';
    }

    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()
            ->label('Guardar alterações')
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
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $record = $this->getRecord();
        $this->newRole = null;

        if ($record instanceof User && ! $record->is(auth()->user())) {
            $role = UserRole::tryFrom((string) ($data['role'] ?? ''));

            if ($role !== null) {
                $this->newRole = $role;
            }
        }

        unset($data['role']);

        return $data;
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();

        if (! $record instanceof User) {
            return;
        }

        $attributes = [];

        if ($this->newRole !== null && $record->role !== $this->newRole) {
            $attributes['role'] = $this->newRole;
        }

        if ($record->wasChanged('email')) {
            $attributes['email_verified_at'] = null;
        }

        if ($attributes !== []) {
            $record->forceFill($attributes)->saveQuietly();
        }
    }

    /**
     * @return array<string, string>
     */
    public function getBreadcrumbs(): array
    {
        $record = $this->getRecord();

        return [
            UserResource::getUrl('index') => 'Utilizadores',
            $record instanceof User ? $record->name : 'Utilizador',
        ];
    }
}
