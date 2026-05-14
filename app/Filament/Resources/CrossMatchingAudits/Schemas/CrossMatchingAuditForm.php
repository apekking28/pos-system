<?php

namespace App\Filament\Resources\CrossMatchingAudits\Schemas;

use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CrossMatchingAuditForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Audit Information')
                ->description('Audit log details - most fields are read-only')
                ->schema([
                    Select::make('document_id')
                        ->relationship('document', 'document_number')
                        ->label('Related Document')
                        ->searchable()
                        ->preload()
                        ->columnSpan(2),

                    Select::make('action')
                        ->options([
                            'uploaded' => 'Document Uploaded',
                            'matched' => 'Document Matched',
                            'unmatched' => 'Document Unmatched',
                            'discrepancy_found' => 'Discrepancy Found',
                            'manual_override' => 'Manual Override',
                            'rule_applied' => 'Matching Rule Applied',
                            'validation_failed' => 'Validation Failed',
                            'approved' => 'Match Approved',
                            'rejected' => 'Match Rejected',
                        ])
                        ->label('Action')
                        ->columnSpan(2),

                    Select::make('severity')
                        ->options([
                            'info' => 'Info',
                            'warning' => 'Warning',
                            'error' => 'Error',
                            'critical' => 'Critical',
                        ])
                        ->label('Severity')
                        ->columnSpan(2),

                    Textarea::make('action_details')
                        ->label('Action Details')
                        ->rows(3)
                        ->columnSpanFull(),
                ])
                ->columns(4)
                ->columnSpanFull(),

            Section::make('State Information')
                ->description('Before and after states for audit trail')
                ->schema([
                    KeyValue::make('before_state')
                        ->label('Before State')
                        ->keyLabel('Field')
                        ->valueLabel('Value')
                        ->columnSpan(2),

                    KeyValue::make('after_state')
                        ->label('After State')
                        ->keyLabel('Field')
                        ->valueLabel('Value')
                        ->columnSpan(2),
                ])
                ->columns(4)
                ->columnSpanFull()
                ->collapsed(),
        ]);
    }
}
