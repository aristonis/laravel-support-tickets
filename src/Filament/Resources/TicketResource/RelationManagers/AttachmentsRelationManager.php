<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Filament\Resources\TicketResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Relation manager for ticket attachments.
 */
class AttachmentsRelationManager extends RelationManager
{
    /**
     * The relationship name.
     */
    protected static string $relationship = 'attachments';

    /**
     * The title for the relation manager.
     */
    protected static ?string $title = 'Attachments';

    /**
     * The icon for the relation manager.
     */
    protected static ?string $icon = 'heroicon-o-paper-clip';

    /**
     * Define the form schema.
     */
    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\FileUpload::make('file')
                    ->required()
                    ->columnSpanFull(),
            ]);
    }

    /**
     * Define the table columns.
     */
    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('original_name')
            ->columns([
                Tables\Columns\TextColumn::make('original_name')
                    ->label('File Name')
                    ->searchable(),

                Tables\Columns\TextColumn::make('mime_type')
                    ->label('Type')
                    ->badge(),

                Tables\Columns\TextColumn::make('file_size')
                    ->label('Size')
                    ->formatStateUsing(fn ($state) => $this->formatFileSize((int) $state)),

                Tables\Columns\TextColumn::make('uploadedBy.name')
                    ->label('Uploaded By')
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Uploaded')
                    ->dateTime()
                    ->sortable(),

                Tables\Columns\ActionsColumn::make('actions')
                    ->actions([
                        Tables\Actions\Action::make('download')
                            ->url(fn ($record) => $record->full_url)
                            ->openUrlInNewTab()
                            ->icon('heroicon-o-arrow-down-tray'),
                    ]),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('mime_type')
                    ->options([
                        'image/jpeg' => 'JPEG Image',
                        'image/png' => 'PNG Image',
                        'application/pdf' => 'PDF',
                        'text/plain' => 'Text',
                    ]),
            ])
            ->actions([
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Format file size for display.
     */
    protected function formatFileSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];

        $size = $bytes;
        $unit = 0;

        while ($size >= 1024 && $unit < count($units) - 1) {
            $size /= 1024;
            $unit++;
        }

        return round($size, 2) . ' ' . $units[$unit];
    }
}
