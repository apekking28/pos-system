<?php

namespace App\Filament\Resources\CrossMatchingAudits\Tables;

use Filament\Tables;
use Filament\Tables\Table;
use Filament\Actions\ViewAction;

class CrossMatchingAuditsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Time')
                    ->dateTime('M d, Y H:i:s')
                    ->sortable()
                    ->description(fn ($record) => $record->action_text)
                    ->weight('font-medium'),

                Tables\Columns\TextColumn::make('action')
                    ->label('Action')
                    ->badge()
                    ->color(fn (string $state): string => match($state) {
                        'uploaded' => 'info',
                        'matched' => 'success',
                        'unmatched' => 'warning',
                        'discrepancy_found' => 'danger',
                        'manual_override' => 'warning',
                        'rule_applied' => 'info',
                        'validation_failed' => 'danger',
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('severity')
                    ->label('Severity')
                    ->badge()
                    ->color(fn (string $state): string => match($state) {
                        'info' => 'info',
                        'warning' => 'warning',
                        'error' => 'danger',
                        'critical' => 'danger',
                        default => 'gray',
                    })
                    ->icon(fn ($record) => $record->severity_icon),

                Tables\Columns\TextColumn::make('action_details')
                    ->label('Details')
                    ->searchable()
                    ->limit(50)
                    ->wrap(),

                Tables\Columns\TextColumn::make('document.document_number')
                    ->label('Document')
                    ->searchable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('performer.name')
                    ->label('User')
                    ->searchable()
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('action')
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
                    ]),

                Tables\Filters\SelectFilter::make('severity')
                    ->options([
                        'info' => 'Info',
                        'warning' => 'Warning',
                        'error' => 'Error',
                        'critical' => 'Critical',
                    ]),
            ])
            ->actions([
                ViewAction::make(),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No audit logs found')
            ->emptyStateDescription('Audit logs will appear here as documents are processed.');
    }
}
