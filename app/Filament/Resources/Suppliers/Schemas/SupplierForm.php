<?php

namespace App\Filament\Resources\Suppliers\Schemas;

use Filament\Schemas\Schema;

class SupplierForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            \Filament\Forms\Components\TextInput::make('name')
                ->required(),
            \Filament\Forms\Components\TextInput::make('phone')
                ->tel(),
            \Filament\Forms\Components\TextInput::make('email')
                ->label('Email address')
                ->email(),
            \Filament\Forms\Components\Textarea::make('address')
                ->columnSpanFull(),
            \Filament\Forms\Components\Textarea::make('contact_person')
                ->columnSpanFull(),
            \Filament\Forms\Components\Toggle::make('is_active')
                ->required(),
        ]);
    }
}
