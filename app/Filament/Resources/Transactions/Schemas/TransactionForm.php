<?php

namespace App\Filament\Resources\Transactions\Schemas;

use Filament\Schemas\Schema;

class TransactionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            \Filament\Forms\Components\TextInput::make('transaction_number')
                ->required(),
            \Filament\Forms\Components\Select::make('customer_id')
                ->relationship('customer', 'name'),
            \Filament\Forms\Components\Select::make('user_id')
                ->relationship('user', 'name')
                ->required(),
            \Filament\Forms\Components\TextInput::make('subtotal')
                ->required()
                ->numeric()
                ->default(0.0),
            \Filament\Forms\Components\TextInput::make('discount_amount')
                ->required()
                ->numeric()
                ->default(0.0),
            \Filament\Forms\Components\TextInput::make('tax_amount')
                ->required()
                ->numeric()
                ->default(0.0),
            \Filament\Forms\Components\TextInput::make('total_price')
                ->required()
                ->numeric()
                ->default(0.0)
                ->prefix('$'),
            \Filament\Forms\Components\TextInput::make('paid_amount')
                ->required()
                ->numeric()
                ->default(0.0),
            \Filament\Forms\Components\TextInput::make('change_amount')
                ->required()
                ->numeric()
                ->default(0.0),
            \Filament\Forms\Components\Select::make('payment_method')
                ->options(['cash' => 'Cash', 'qris' => 'Qris', 'transfer' => 'Transfer'])
                ->default('cash')
                ->required(),
            \Filament\Forms\Components\Select::make('status')
                ->options([
                    'pending' => 'Pending',
                    'completed' => 'Completed',
                    'cancelled' => 'Cancelled',
                    'refunded' => 'Refunded',
                ])
                ->default('completed')
                ->required(),
            \Filament\Forms\Components\Textarea::make('notes')
                ->columnSpanFull(),
            \Filament\Forms\Components\DateTimePicker::make('transaction_date')
                ->required(),
        ]);
    }
}
