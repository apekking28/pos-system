<?php

namespace App\Filament\Resources\CrossMatchingAudits\Pages;

use App\Filament\Resources\CrossMatchingAudits\CrossMatchingAuditResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCrossMatchingAudit extends EditRecord
{
    protected static string $resource = CrossMatchingAuditResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
