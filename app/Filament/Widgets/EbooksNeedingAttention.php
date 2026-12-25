<?php

namespace App\Filament\Widgets;

use App\Enums\EbookStatus;
use App\Filament\Resources\Ebooks\EbookResource;
use App\Models\Ebook;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Ebooks que precisam de intervenção: PDFs ainda a processar ou que falharam.
 * Não mostra quem carregou o ficheiro.
 */
final class EbooksNeedingAttention extends TableWidget
{
    protected static ?int $sort = 2;

    public static function isLazyLoaded(): bool
    {
        return false;
    }

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->role->canAccessPanel();
    }

    public function getTableHeading(): string
    {
        return 'Ebooks a processar ou com falha';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Ebook::query()
                    ->whereIn('status', [
                        EbookStatus::AProcessar,
                        EbookStatus::Falhou,
                    ])
                    ->latest('updated_at')
                    ->limit(5),
            )
            ->columns([
                TextColumn::make('title')
                    ->label('Ebook')
                    ->limit(36),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (EbookStatus $state): string => $state->label())
                    ->color(fn (EbookStatus $state): string => $state->color()),
                TextColumn::make('updated_at')
                    ->label('Actualizado')
                    ->since(),
            ])
            ->paginated(false)
            ->stackedOnMobile()
            ->headerActions([
                Action::make('all')
                    ->label('Ver Ebooks')
                    ->url(EbookResource::getUrl('index'))
                    ->link()
                    ->color('primary'),
            ])
            ->emptyStateHeading('Nada à espera')
            ->emptyStateDescription('Os Ebooks em processamento ou com falha aparecem aqui.')
            ->emptyStateIcon('heroicon-o-check-circle');
    }
}
