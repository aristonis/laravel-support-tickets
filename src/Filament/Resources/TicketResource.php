<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets\Filament\Resources;

use Aristonis\LaravelSupportTickets\Enums\TicketStatus;
use Aristonis\LaravelSupportTickets\Enums\TicketPriority;
use Aristonis\LaravelSupportTickets\Enums\TicketType;
use Aristonis\LaravelSupportTickets\Filament\Resources\TicketResource\Pages;
use Aristonis\LaravelSupportTickets\Filament\Resources\TicketResource\RelationManagers;
use Aristonis\LaravelSupportTickets\Models\Ticket;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Filament resource for Ticket model.
 */
class TicketResource extends Resource
{
    /**
     * The model class.
     */
    protected static ?string $model = Ticket::class;

    /**
     * The navigation icon.
     */
    protected static ?string $navigationIcon = 'heroicon-o-ticket';

    /**
     * The navigation group.
     */
    protected static ?string $navigationGroup = 'Support';

    /**
     * The navigation sort order.
     */
    protected static ?int $navigationSort = 10;

    /**
     * Get the display title.
     */
    public static function getLabel(): string
    {
        return 'Support Ticket';
    }

    /**
     * Get the plural display title.
     */
    public static function getPluralLabel(): string
    {
        return 'Support Tickets';
    }

    /**
     * Define the form schema.
     */
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Ticket Details')
                    ->schema([
                        Forms\Components\TextInput::make('subject')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\Select::make('status')
                            ->options(TicketStatus::class)
                            ->required()
                            ->default(TicketStatus::OPEN->value),

                        Forms\Components\Select::make('priority')
                            ->options(TicketPriority::class)
                            ->required()
                            ->default(TicketPriority::NORMAL->value),

                        Forms\Components\Select::make('type')
                            ->options(TicketType::class)
                            ->required()
                            ->default(TicketType::QUESTION->value),

                        Forms\Components\RichEditor::make('description')
                            ->required()
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Assignment')
                    ->schema([
                        Forms\Components\Select::make('assigned_to_id')
                            ->label('Assignee')
                            ->relationship('assignedTo', 'name')
                            ->searchable()
                            ->preload(),
                    ])
                    ->columns(1),
            ]);
    }

    /**
     * Define the table columns.
     */
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('subject')
                    ->label('Subject')
                    ->searchable()
                    ->limit(50),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (TicketStatus $state): string => match ($state) {
                        TicketStatus::OPEN => 'gray',
                        TicketStatus::IN_PROGRESS => 'info',
                        TicketStatus::PENDING => 'warning',
                        TicketStatus::RESOLVED => 'success',
                        TicketStatus::CLOSED => 'danger',
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('priority')
                    ->label('Priority')
                    ->badge()
                    ->color(fn (TicketPriority $state): string => match ($state) {
                        TicketPriority::LOW => 'gray',
                        TicketPriority::NORMAL => 'info',
                        TicketPriority::HIGH => 'warning',
                        TicketPriority::URGENT => 'danger',
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('type')
                    ->label('Type')
                    ->badge()
                    ->sortable(),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Created By')
                    ->sortable(),

                Tables\Columns\TextColumn::make('assignedTo.name')
                    ->label('Assigned To')
                    ->sortable()
                    ->placeholder('Unassigned'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Updated')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(TicketStatus::class),

                Tables\Filters\SelectFilter::make('priority')
                    ->options(TicketPriority::class),

                Tables\Filters\SelectFilter::make('type')
                    ->options(TicketType::class),

                Tables\Filters\TernaryFilter::make('assigned')
                    ->label('Assigned')
                    ->placeholder('All')
                    ->trueLabel('Assigned')
                    ->falseLabel('Unassigned')
                    ->query(fn ($query, $state) => match ($state) {
                        true => $query->whereNotNull('assigned_to_id'),
                        false => $query->whereNull('assigned_to_id'),
                        default => $query,
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    /**
     * Get the resource relations.
     *
     * @return array<class-string>
     */
    public static function getRelations(): array
    {
        return [
            RelationManagers\CommentsRelationManager::class,
            RelationManagers\AttachmentsRelationManager::class,
        ];
    }

    /**
     * Get the resource pages.
     *
     * @return array<string, class-string>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTickets::route('/'),
            'create' => Pages\CreateTicket::route('/create'),
            'view' => Pages\ViewTicket::route('/{record}'),
            'edit' => Pages\EditTicket::route('/{record}/edit'),
        ];
    }

    /**
     * Get the navigation badge count.
     */
    public static function getNavigationBadge(): ?string
    {
        return static::$model::where('status', TicketStatus::OPEN->value)->count();
    }

    /**
     * Get the navigation badge color.
     */
    public static function getNavigationBadgeColor(): ?string
    {
        $count = static::$model::where('status', TicketStatus::OPEN->value)->count();

        return $count > 10 ? 'danger' : ($count > 5 ? 'warning' : 'info');
    }
}
