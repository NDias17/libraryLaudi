<?php

namespace App\Filament\Resources\Purchases\Schemas;

use App\Enums\PurchaseStatus;
use App\Models\PaymentProof;
use App\Models\Purchase;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class PurchaseInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Compra')
                    ->description('Referência, leitora e Ebook associados a esta compra.')
                    ->schema([
                        TextEntry::make('reference_code')
                            ->label('Código')
                            ->weight('bold'),
                        TextEntry::make('status')
                            ->label('Estado')
                            ->badge()
                            ->formatStateUsing(fn (PurchaseStatus $state): string => $state->label())
                            ->color(fn (PurchaseStatus $state): string => $state->color()),
                        TextEntry::make('user.name')
                            ->label('Leitor'),
                        TextEntry::make('user.email')
                            ->label('Email'),
                        TextEntry::make('ebook.title')
                            ->label('Ebook'),
                        TextEntry::make('created_at')
                            ->label('Criada em')
                            ->dateTime('d/m/Y H:i'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Valores')
                    ->description('Preço original, cupão aplicado e valor final.')
                    ->schema([
                        TextEntry::make('original_price_kz')
                            ->label('Preço original')
                            ->formatStateUsing(fn (int $state): string => number_format($state, 0, ',', '.').' Kz'),
                        TextEntry::make('coupon.percentage')
                            ->label('Cupão aplicado')
                            ->formatStateUsing(fn (?int $state, Purchase $record): string => match (true) {
                                $state === null => '—',
                                $record->status === PurchaseStatus::Rejeitada,
                                $record->status === PurchaseStatus::Cancelada => $state.'% (libertado)',
                                default => $state.'%',
                            })
                            ->placeholder('—'),
                        TextEntry::make('discount_kz')
                            ->label('Desconto')
                            ->formatStateUsing(fn (int $state): string => number_format($state, 0, ',', '.').' Kz'),
                        TextEntry::make('final_price_kz')
                            ->label('Preço final')
                            ->formatStateUsing(fn (int $state): string => number_format($state, 0, ',', '.').' Kz'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Revisão')
                    ->description('Decisão, motivo e prazo do comprovativo.')
                    ->schema([
                        TextEntry::make('reviewedBy.name')
                            ->label('Revista por')
                            ->placeholder('—'),
                        TextEntry::make('reviewed_at')
                            ->label('Revista em')
                            ->dateTime('d/m/Y H:i')
                            ->placeholder('—'),
                        TextEntry::make('expires_at')
                            ->label('Comprovativo até')
                            ->dateTime('d/m/Y H:i')
                            ->placeholder('—'),
                        TextEntry::make('rejection_reason')
                            ->label('Motivo da rejeição')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Comprovativos')
                    ->description('Ficheiros enviados pela leitora. A abertura usa a rota privada.')
                    ->schema([
                        RepeatableEntry::make('proofs')
                            ->hiddenLabel()
                            ->columnSpanFull()
                            ->schema([
                                TextEntry::make('created_at')
                                    ->label('Enviado em')
                                    ->dateTime('d/m/Y H:i'),
                                TextEntry::make('mime_type')
                                    ->label('Tipo'),
                                TextEntry::make('size_bytes')
                                    ->label('Tamanho')
                                    ->formatStateUsing(fn (int $state): string => number_format($state / 1024, 0, ',', '.').' KB'),
                                TextEntry::make('download')
                                    ->label('Ficheiro')
                                    ->html()
                                    ->state(fn (PaymentProof $proof): HtmlString => new HtmlString(
                                        '<a class="laudi-proof-link" href="'.e(route('purchases.proof', [$proof->purchase_id, $proof->id])).'" target="_blank" rel="noopener">Abrir comprovativo</a>',
                                    )),
                            ])
                            ->columns(2)
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
