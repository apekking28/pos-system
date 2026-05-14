<?php

namespace App\Filament\Resources\Purchases\Schemas;

use Filament\Schemas\Schema;

class PurchaseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            \Filament\Forms\Components\TextInput::make('purchase_number')
                ->required(),
            \Filament\Forms\Components\Select::make('supplier_id')
                ->relationship('supplier', 'name')
                ->required(),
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
            \Filament\Forms\Components\Select::make('status')
                ->options(['pending' => 'Pending', 'received' => 'Received', 'cancelled' => 'Cancelled'])
                ->default('pending')
                ->required(),
            \Filament\Forms\Components\Textarea::make('notes')
                ->columnSpanFull(),
            \Filament\Forms\Components\DateTimePicker::make('purchase_date')
                ->required(),
            \Filament\Forms\Components\DateTimePicker::make('received_at'),
        ]);
    }
}
