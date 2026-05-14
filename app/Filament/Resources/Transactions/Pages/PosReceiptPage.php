<?php

namespace App\Filament\Resources\Transactions\Pages;

use App\Filament\Resources\Transactions\TransactionResource;
use App\Models\Transaction;
use Filament\Pages\Page;
use Filament\Actions\Action;

class PosReceiptPage extends Page
{
    protected static string $resource = TransactionResource::class;
    
    public function getView(): string
    {
        return 'filament.resources.transactions.pages.pos-receipt-page';
    }
    
    public static function getNavigationLabel(): string
    {
        return 'Receipt';
    }

    public static function getNavigationIcon(): string
    {
        return 'heroicon-o-receipt';
    }
    
    public Transaction $transaction;

    public function mount($record): void
    {
        $this->transaction = Transaction::with(['transactionItems.product', 'customer', 'user'])->findOrFail($record);
    }

    public function getTitle(): string
    {
        return 'Transaction Receipt';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('print')
                ->label('Print Receipt')
                ->icon('heroicon-o-printer')
                ->color('success')
                ->openUrlInNewTab()
                ->url(fn () => route('transactions.print', $this->transaction)),
                
            Action::make('newTransaction')
                ->label('New Transaction')
                ->icon('heroicon-o-plus')
                ->url(PosPage::getUrl()),
                
            Action::make('backToList')
                ->label('Back to Transactions')
                ->icon('heroicon-o-arrow-left')
                ->url(TransactionResource::getUrl('index')),
        ];
    }
}
