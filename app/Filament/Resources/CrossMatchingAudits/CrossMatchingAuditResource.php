<?php

namespace App\Filament\Resources\CrossMatchingAudits;

use App\Filament\Resources\CrossMatchingAudits\Pages\ListCrossMatchingAudits;
use App\Filament\Resources\CrossMatchingAudits\Tables\CrossMatchingAuditsTable;
use App\Models\CrossMatchingAudit;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Support\Icons\Heroicon;

class CrossMatchingAuditResource extends Resource
{
    protected static ?string $model = CrossMatchingAudit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocument;

    protected static ?string $navigationLabel = 'Audit Logs';

    protected static ?string $modelLabel = 'Audit Log';

    protected static ?string $pluralModelLabel = 'Audit Logs';

    protected static ?int $navigationSort = 4;

    public static function table(Table $table): Table
    {
        return CrossMatchingAuditsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCrossMatchingAudits::route('/'),
        ];
    }
}
