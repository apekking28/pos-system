<?php

namespace App\Filament\Resources\DocumentTypes\Schemas;

use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DocumentTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Document Type Information')
                ->description('Define the document type properties and validation rules')
                ->schema([
                    \Filament\Forms\Components\TextInput::make('name')
                        ->required()
                        ->maxLength(255)
                        ->label('Document Type Name')
                        ->placeholder('e.g., Sales Invoice, Purchase Order')
                        ->columnSpanFull(),

                    \Filament\Forms\Components\TextInput::make('code')
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true)
                        ->label('Type Code')
                        ->placeholder('e.g., SALES_INV, PURCH_PO')
                        ->helperText('Unique identifier for this document type')
                        ->columnSpan(2),

                    \Filament\Forms\Components\Select::make('category')
                        ->required()
                        ->options([
                            'transaction' => 'Transaction',
                            'purchase' => 'Purchase',
                            'stock' => 'Stock Movement',
                            'customer' => 'Customer',
                            'supplier' => 'Supplier',
                            'financial' => 'Financial',
                        ])
                        ->label('Category')
                        ->default('transaction')
                        ->columnSpan(2),

                    \Filament\Forms\Components\Textarea::make('description')
                        ->label('Description')
                        ->rows(3)
                        ->placeholder('Describe what this document type is used for')
                        ->columnSpanFull(),

                    \Filament\Forms\Components\Toggle::make('requires_validation')
                        ->label('Requires Validation')
                        ->default(true)
                        ->helperText('Documents of this type must pass validation before processing')
                        ->columnSpan(2),

                    \Filament\Forms\Components\Toggle::make('is_active')
                        ->label('Is Active')
                        ->default(true)
                        ->helperText('Enable this document type for use in the system')
                        ->columnSpan(2),

                    \Filament\Forms\Components\KeyValue::make('validation_rules')
                        ->label('Validation Rules')
                        ->keyLabel('Rule Name')
                        ->valueLabel('Rule Value')
                        ->columnSpanFull()
                        ->helperText('Define custom validation rules for this document type'),
                ])
                ->columns(4)
                ->columnSpanFull(),
        ]);
    }
}
