<?php

namespace App\Filament\Widgets;

use App\Enums\PurchaseStatus;
use App\Filament\Resources\Purchases\PurchaseResource;
use App\Models\Purchase;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Compras com comprovativo à espera de decisão. Mostra só o necessário para
 * triagem; o detalhe (e os dados da leitora) ficam na página da compra.
 */
final class PendingPurchases extends TableWidget
{
    protected static ?int $sort = 1;

    public static function isLazyLoaded(): bool
    {
        return false;
    }

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isAdmin();
    }

    public function getTableHeading(): string
    {
        return 'Compras por validar';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Purchase::query()
                    ->where('status', PurchaseStatus::EmValidacao)
                    ->with('ebook')
                    ->latest()
                    ->limit(5),
            )
            ->columns([
                TextColumn::make('reference_code')
                    ->label('Código')
                    ->weight('bold')
                    ->extraAttributes(['class' => 'laudi-code-link-cell'])
                    ->url(fn (Purchase $record): string => PurchaseResource::getUrl('view', ['record' => $record])),
                TextColumn::make('ebook.title')
                    ->label('Ebook')
                    ->limit(24),
                TextColumn::make('updated_at')
                    ->label('Enviada')
                    ->since(),
            ])
            ->paginated(false)
            ->stackedOnMobile()
            ->headerActions([
                Action::make('all')
                    ->label('Ver todas')
                    ->url(PurchaseResource::getUrl('index'))
                    ->link()
                    ->color('primary'),
            ])
            ->emptyStateHeading('Sem compras por validar')
            ->emptyStateDescription('Quando uma leitora enviar comprovativo, a compra aparece aqui.')
            ->emptyStateIcon('heroicon-o-check-circle');
    }
}
