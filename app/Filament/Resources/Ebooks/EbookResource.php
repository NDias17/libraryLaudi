<?php

namespace App\Filament\Resources\Ebooks;

use App\Filament\Resources\Ebooks\Pages\CreateEbook;
use App\Filament\Resources\Ebooks\Pages\EditEbook;
use App\Filament\Resources\Ebooks\Pages\ListEbooks;
use App\Filament\Resources\Ebooks\Pages\ViewEbook;
use App\Filament\Resources\Ebooks\Schemas\EbookForm;
use App\Filament\Resources\Ebooks\Schemas\EbookInfolist;
use App\Filament\Resources\Ebooks\Tables\EbooksTable;
use App\Models\Ebook;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class EbookResource extends Resource
{
    protected static ?string $model = Ebook::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Catálogo';

    protected static ?string $navigationLabel = 'Ebooks';

    protected static ?string $modelLabel = 'Ebook';

    protected static ?string $pluralModelLabel = 'Ebooks';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return EbookForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return EbookInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EbooksTable::configure($table);
    }

    public static function canViewAny(): bool
    {
        return static::canManageCatalog();
    }

    public static function canCreate(): bool
    {
        return static::canManageCatalog();
    }

    public static function canView(Model $record): bool
    {
        return static::canManageCatalog();
    }

    public static function canEdit(Model $record): bool
    {
        return static::canManageCatalog();
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEbooks::route('/'),
            'create' => CreateEbook::route('/create'),
            'view' => ViewEbook::route('/{record}'),
            'edit' => EditEbook::route('/{record}/edit'),
        ];
    }

    /**
     * O catálogo é gerido pelos mesmos papéis que entram no painel.
     */
    protected static function canManageCatalog(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->role->canAccessPanel();
    }
}
