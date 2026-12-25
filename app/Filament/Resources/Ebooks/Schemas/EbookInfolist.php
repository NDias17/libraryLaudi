<?php

namespace App\Filament\Resources\Ebooks\Schemas;

use App\Models\Ebook;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class EbookInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(['default' => 1, 'lg' => 2])
                    ->schema([
                        Section::make()
                            ->schema([
                                Placeholder::make('cover')
                                    ->hiddenLabel()
                                    ->content(fn (Ebook $record): HtmlString => new HtmlString(
                                        view('filament.ebook-view-cover', ['ebook' => $record])->render(),
                                    )),
                            ])
                            ->columnSpan(1),
                        Section::make('Dados')
                            ->schema([
                                Placeholder::make('data')
                                    ->hiddenLabel()
                                    ->content(fn (Ebook $record): HtmlString => new HtmlString(
                                        view('filament.ebook-view-data', ['ebook' => $record->refresh()])->render(),
                                    )),
                            ])
                            ->columnSpan(1),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
