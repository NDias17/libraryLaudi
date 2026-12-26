<?php

namespace App\Filament\Resources\Purchases\Schemas;

use App\Models\Purchase;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class PurchaseInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(['default' => 1, 'lg' => 2])
                    ->schema([
                        Grid::make(1)
                            ->schema([
                                Section::make('Compra')
                                    ->heading(function (Purchase $record): HtmlString {
                                        return new HtmlString(
                                            '<span class="laudi-section-title-row"><span>Compra</span><span class="laudi-badge laudi-badge-'.e($record->status->value).'">'.e($record->status->label()).'</span></span>',
                                        );
                                    })
                                    ->schema([
                                        Placeholder::make('purchase')
                                            ->hiddenLabel()
                                            ->content(fn (Purchase $record): HtmlString => new HtmlString(
                                                view('filament.purchase-detail', ['purchase' => $record->loadMissing(['user', 'ebook', 'coupon'])])->render(),
                                            )),
                                    ]),
                                Section::make('Percurso')
                                    ->schema([
                                        Placeholder::make('timeline')
                                            ->hiddenLabel()
                                            ->content(fn (Purchase $record): HtmlString => new HtmlString(
                                                view('filament.purchase-timeline', ['purchase' => $record->loadMissing(['proofs'])])->render(),
                                            )),
                                    ]),
                            ])
                            ->columnSpan(1),

                        Section::make('Comprovativo')
                            ->schema([
                                Placeholder::make('proof')
                                    ->hiddenLabel()
                                    ->content(fn (Purchase $record): HtmlString => new HtmlString(
                                        view('filament.purchase-proof', ['purchase' => $record->loadMissing('proofs')])->render(),
                                    )),
                            ])
                            ->columnSpan(1),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
