<?php

namespace App\Filament\Resources\Transactions\Pages;

use App\Filament\Resources\Transactions\TransactionResource;
use Filament\Actions\CreateAction;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListTransactions extends ListRecords
{
    protected static string $resource = TransactionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pos_terminal')
                ->label('POS Terminal')
                ->icon('heroicon-o-shopping-cart')
                ->url('/admin/pos')
                ->color('success'),
            CreateAction::make(),
        ];
    }
}
