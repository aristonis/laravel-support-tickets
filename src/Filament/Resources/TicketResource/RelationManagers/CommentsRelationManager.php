<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Filament\Resources\TicketResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Relation manager for ticket comments.
 */
class CommentsRelationManager extends RelationManager
{
    /**
     * The relationship name.
     */
    protected static string $relationship = 'comments';

    /**
     * The title for the relation manager.
     */
    protected static ?string $title = 'Comments';

    /**
     * The icon for the relation manager.
     */
    protected static ?string $icon = 'heroicon-o-chat-bubble-left-right';

    /**
     * Define the form schema.
     */
    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\RichEditor::make('content')
                    ->required()
                    ->columnSpanFull(),

                Forms\Components\Toggle::make('is_internal')
                    ->label('Internal Note')
                    ->helperText('Internal notes are only visible to staff'),
            ]);
    }

    /**
     * Define the table columns.
     */
    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('content')
            ->columns([
                Tables\Columns\TextColumn::make('content')
                    ->label('Comment')
                    ->limit(100)
                    ->searchable(),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Author')
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_internal')
                    ->label('Internal')
                    ->boolean(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_internal')
                    ->label('Internal')
                    ->placeholder('All')
                    ->trueLabel('Internal Only')
                    ->falseLabel('Public Only'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
