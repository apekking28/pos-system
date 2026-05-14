<?php

namespace App\Filament\Resources\Products\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Product Information')
                ->description('Basic product information')
                ->schema([
                    Select::make('category_id')
                        ->relationship('category', 'name')
                        ->searchable()
                        ->required()
                        ->preload(),
                    TextInput::make('sku')
                        ->label('SKU')
                        ->helperText('Auto-generated if left empty')
                        ->unique(ignoreRecord: true),
                    TextInput::make('barcode')
                        ->helperText('Auto-generated if left empty')
                        ->unique(ignoreRecord: true),
                    TextInput::make('name')
                        ->required()
                        ->maxLength(255),
                    Textarea::make('description')
                        ->rows(3)
                        ->columnSpanFull(),
                ])
                ->columns(2),

            Section::make('Pricing & Inventory')
                ->schema([
                    TextInput::make('buy_price')
                        ->label('Buy Price')
                        ->required()
                        ->numeric()
                        ->prefix('Rp')
                        ->default(0.0),
                    TextInput::make('sell_price')
                        ->label('Sell Price')
                        ->required()
                        ->numeric()
                        ->prefix('Rp')
                        ->default(0.0),
                    TextInput::make('stock')
                        ->label('Current Stock')
                        ->required()
                        ->numeric()
                        ->default(0)
                        ->minValue(0),
                    TextInput::make('min_stock')
                        ->label('Minimum Stock')
                        ->required()
                        ->numeric()
                        ->default(5)
                        ->helperText('Low stock alert threshold')
                        ->minValue(0),
                ])
                ->columns(2),

            Section::make('Product Image')
                ->schema([
                    FileUpload::make('image')
                        ->image()
                        ->imageEditor()
                        ->directory('products')
                        ->maxSize(2048)
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->helperText('Upload product image (JPEG, PNG, or WebP, max 2MB)')
                        ->columnSpanFull(),
                ])
                ->columns(1),

            Section::make('Settings')
                ->schema([
                    Toggle::make('is_active')
                        ->label('Active')
                        ->default(true)
                        ->helperText('Inactive products will not appear in POS'),
                ])
                ->columns(1),
        ]);
    }
}
