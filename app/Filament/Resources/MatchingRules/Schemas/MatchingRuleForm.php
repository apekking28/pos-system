<?php

namespace App\Filament\Resources\MatchingRules\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MatchingRuleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Rule Information')
                ->description('Define the matching rule properties')
                ->schema([
                    TextInput::make('name')
                        ->required()
                        ->maxLength(255)
                        ->label('Rule Name')
                        ->placeholder('e.g., Sales Invoice to Transaction - Exact Match')
                        ->columnSpanFull(),

                    TextInput::make('code')
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true)
                        ->label('Rule Code')
                        ->placeholder('e.g., SALES_INV_TXN_EXACT')
                        ->helperText('Unique identifier for this matching rule')
                        ->columnSpan(2),
                ])
                ->columns(2)
                ->columnSpanFull(),

            Section::make('Matching Configuration')
                ->description('Define how documents should be matched')
                ->schema([
                    Select::make('document_type_id')
                        ->relationship('documentType', 'name')
                        ->required()
                        ->label('Document Type')
                        ->searchable()
                        ->preload()
                        ->columnSpan(2),

                    Select::make('target_entity')
                        ->required()
                        ->options([
                            'transaction' => 'Transaction',
                            'purchase' => 'Purchase',
                            'stock_movement' => 'Stock Movement',
                            'customer' => 'Customer',
                            'supplier' => 'Supplier',
                        ])
                        ->label('Target Entity')
                        ->columnSpan(2),

                    Select::make('priority')
                        ->required()
                        ->options([
                            'low' => 'Low',
                            'medium' => 'Medium',
                            'high' => 'High',
                            'critical' => 'Critical',
                        ])
                        ->default('medium')
                        ->label('Priority')
                        ->helperText('Higher priority rules are evaluated first')
                        ->columnSpan(2),

                    TextInput::make('tolerance_percentage')
                        ->required()
                        ->numeric()
                        ->default(0.00)
                        ->step(0.01)
                        ->max(100)
                        ->suffix('%')
                        ->label('Tolerance Percentage')
                        ->helperText('Acceptable variance for amount matching')
                        ->columnSpan(2),
                ])
                ->columns(4)
                ->columnSpanFull(),

            Section::make('Matching Conditions')
                ->description('Define conditions for matching')
                ->schema([
                    Toggle::make('match_conditions.date_range')
                        ->label('Match by Date Range')
                        ->default(true)
                        ->columnSpan(2),

                    Toggle::make('match_conditions.amount_match')
                        ->label('Match by Amount')
                        ->default(true)
                        ->columnSpan(2),

                    Toggle::make('match_conditions.reference_match')
                        ->label('Match by Reference Number')
                        ->default(false)
                        ->columnSpan(2),

                    TextInput::make('match_conditions.date_range_days')
                        ->label('Date Range (Days)')
                        ->numeric()
                        ->default(7)
                        ->min(1)
                        ->max(365)
                        ->columnSpan(2),
                ])
                ->columns(4)
                ->columnSpanFull(),

            Section::make('Rule Settings')
                ->description('Configure rule behavior and requirements')
                ->schema([
                    Toggle::make('require_approval')
                        ->label('Require Manual Approval')
                        ->default(false)
                        ->helperText('Matches from this rule require manual approval')
                        ->columnSpan(2),

                    Toggle::make('is_active')
                        ->label('Active')
                        ->default(true)
                        ->helperText('Enable this matching rule')
                        ->columnSpan(2),

                    TextInput::make('usage_count')
                        ->label('Usage Count')
                        ->numeric()
                        ->default(0)
                        ->disabled()
                        ->columnSpan(2),
                ])
                ->columns(4)
                ->columnSpanFull(),
        ]);
    }
}
