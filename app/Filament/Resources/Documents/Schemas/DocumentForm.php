<?php

namespace App\Filament\Resources\Documents\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DocumentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Document Information')
                ->description('Basic document details and classification')
                ->schema([
                    Select::make('document_type_id')
                        ->relationship('documentType', 'name')
                        ->required()
                        ->label('Document Type')
                        ->searchable()
                        ->preload()
                        ->columnSpan(2),

                    TextInput::make('document_number')
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true)
                        ->label('Document Number')
                        ->placeholder('e.g., INV-2026-001')
                        ->columnSpan(2),

                    TextInput::make('external_reference')
                        ->maxLength(255)
                        ->label('External Reference')
                        ->placeholder('e.g., supplier reference number')
                        ->columnSpan(2),

                    DatePicker::make('document_date')
                        ->required()
                        ->label('Document Date')
                        ->default(now())
                        ->columnSpan(2),
                ])
                ->columns(4)
                ->columnSpanFull(),

            Section::make('Financial Information')
                ->description('Amount and currency details')
                ->schema([
                    TextInput::make('amount')
                        ->required()
                        ->numeric()
                        ->prefix('Rp')
                        ->label('Amount')
                        ->default(0)
                        ->columnSpan(2),

                    Select::make('currency')
                        ->options([
                            'IDR' => 'Indonesian Rupiah',
                            'USD' => 'US Dollar',
                            'EUR' => 'Euro',
                        ])
                        ->default('IDR')
                        ->label('Currency')
                        ->columnSpan(2),

                    Select::make('status')
                        ->options([
                            'pending' => 'Pending',
                            'matched' => 'Matched',
                            'partial_match' => 'Partial Match',
                            'unmatched' => 'Unmatched',
                            'discrepancy' => 'Discrepancy',
                            'cancelled' => 'Cancelled',
                        ])
                        ->default('pending')
                        ->label('Status')
                        ->columnSpan(2),

                    Textarea::make('notes')
                        ->label('Notes')
                        ->rows(3)
                        ->columnSpan(2),
                ])
                ->columns(4)
                ->columnSpanFull(),

            Section::make('Document File')
                ->description('Upload document file (optional)')
                ->schema([
                    FileUpload::make('file_path')
                        ->label('Document File')
                        ->disk('public')
                        ->directory('documents')
                        ->maxSize(10240) // 10MB
                        ->acceptedFileTypes(['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx'])
                        ->columnSpanFull(),
                ])
                ->columnSpanFull(),

            Section::make('Additional Information')
                ->description('Extra metadata and extracted content')
                ->schema([
                    Textarea::make('extracted_text')
                        ->label('Extracted Text')
                        ->rows(5)
                        ->helperText('OCR-extracted or manually entered text content')
                        ->columnSpanFull(),

                    KeyValue::make('metadata')
                        ->label('Metadata')
                        ->keyLabel('Field Name')
                        ->valueLabel('Value')
                        ->columnSpanFull(),
                ])
                ->columns(4)
                ->columnSpanFull()
                ->collapsed(),
        ]);
    }
}
