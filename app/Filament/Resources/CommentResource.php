<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CommentResource\Pages;
use App\Models\Comment;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class CommentResource extends Resource
{
    protected static ?string $model = Comment::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?string $navigationGroup = 'Moderation';

    protected static ?int $navigationSort = 1;

    public static function getNavigationLabel(): string
    {
        return __('Comments');
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::pending()->count() ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('Comment'))
                    ->schema([
                        Forms\Components\Select::make('content_id')
                            ->relationship('content', 'id')
                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->getTranslationOrFallback()?->title ?? "Content #{$record->id}")
                            ->disabled(),
                        Forms\Components\Select::make('user_id')
                            ->relationship('user', 'name')
                            ->disabled(),
                        Forms\Components\Select::make('parent_id')
                            ->relationship('parent', 'id')
                            ->getOptionLabelFromRecordUsing(fn ($record) => mb_substr($record->body, 0, 50) . '...')
                            ->disabled(),
                        Forms\Components\Textarea::make('body')
                            ->required()
                            ->rows(4)
                            ->columnSpanFull(),
                        Forms\Components\Select::make('status')
                            ->options([
                                'pending' => __('Pending'),
                                'approved' => __('Approved'),
                                'rejected' => __('Rejected'),
                                'spam' => __('Spam'),
                            ])
                            ->required()
                            ->native(false),
                    ])
                    ->columns(2),
                
                Forms\Components\Section::make(__('Metadata'))
                    ->schema([
                        Forms\Components\TextInput::make('ip_address')
                            ->disabled(),
                        Forms\Components\TextInput::make('page_locale')
                            ->disabled(),
                        Forms\Components\Textarea::make('user_agent')
                            ->disabled()
                            ->rows(2)
                            ->columnSpanFull(),
                    ])
                    ->collapsed(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->sortable(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label(__('User'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('content_title')
                    ->label(__('Content'))
                    ->getStateUsing(fn ($record) => $record->content->getTranslationOrFallback()?->title ?? '-')
                    ->limit(30),
                Tables\Columns\TextColumn::make('body')
                    ->label(__('Comment'))
                    ->limit(50)
                    ->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'pending' => 'warning',
                        'rejected' => 'danger',
                        'spam' => 'gray',
                        default => 'gray',
                    }),
                Tables\Columns\IconColumn::make('parent_id')
                    ->label(__('Reply'))
                    ->boolean()
                    ->getStateUsing(fn ($record): bool => $record->parent_id !== null),
                Tables\Columns\TextColumn::make('ip_address')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => __('Pending'),
                        'approved' => __('Approved'),
                        'rejected' => __('Rejected'),
                        'spam' => __('Spam'),
                    ]),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('approve')
                    ->label(__('Approve'))
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (Comment $record): bool => $record->status !== 'approved')
                    ->action(fn (Comment $record) => $record->approve()),
                Tables\Actions\Action::make('reject')
                    ->label(__('Reject'))
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->visible(fn (Comment $record): bool => $record->status !== 'rejected')
                    ->action(fn (Comment $record) => $record->reject()),
                Tables\Actions\Action::make('spam')
                    ->label(__('Mark Spam'))
                    ->icon('heroicon-o-shield-exclamation')
                    ->color('gray')
                    ->visible(fn (Comment $record): bool => $record->status !== 'spam')
                    ->action(fn (Comment $record) => $record->markAsSpam()),
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('approve')
                        ->label(__('Approve Selected'))
                        ->icon('heroicon-o-check')
                        ->action(fn ($records) => $records->each->approve()),
                    Tables\Actions\BulkAction::make('reject')
                        ->label(__('Reject Selected'))
                        ->icon('heroicon-o-x-mark')
                        ->color('danger')
                        ->action(fn ($records) => $records->each->reject()),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListComments::route('/'),
            'view' => Pages\ViewComment::route('/{record}'),
            'edit' => Pages\EditComment::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ])
            ->with(['user', 'content.translations']);
    }
}
