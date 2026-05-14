<?php

namespace App\Filament\Resources\CrossMatchingAudits\Pages;

use App\Filament\Resources\CrossMatchingAudits\CrossMatchingAuditResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCrossMatchingAudits extends ListRecords
{
    protected static string $resource = CrossMatchingAuditResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
