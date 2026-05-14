<?php

namespace App\Filament\Resources\Customers\Schemas;

use Filament\Schemas\Schema;

class CustomerForm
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
            \Filament\Forms\Components\TextInput::make('points')
                ->required()
                ->numeric()
                ->default(0),
            \Filament\Forms\Components\Toggle::make('is_member')
                ->required(),
            \Filament\Forms\Components\DatePicker::make('member_since'),
            \Filament\Forms\Components\Toggle::make('is_active')
                ->required(),
        ]);
    }
}
