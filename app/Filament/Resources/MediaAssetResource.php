<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MediaAssetResource\Pages;
use App\Jobs\ProcessMediaAsset;
use App\Models\MediaAsset;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaAssetResource extends Resource
{
    protected static ?string $model = MediaAsset::class;

    protected static ?string $navigationIcon = 'heroicon-o-photo';

    protected static ?string $navigationGroup = 'Media';

    protected static ?int $navigationSort = 1;

    public static function getNavigationLabel(): string
    {
        return __('Media Library');
    }

    public static function getModelLabel(): string
    {
        return __('Media');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('Upload'))
                    ->schema([
                        Forms\Components\FileUpload::make('file')
                            ->label(__('File'))
                            ->disk('originals')
                            ->directory('uploads')
                            ->visibility('private')
                            ->maxSize(102400)
                            ->acceptedFileTypes([
                                'image/*',
                                'video/*',
                                'application/pdf',
                                'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                                'application/vnd.ms-powerpoint',
                            ])
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Forms\Set $set, $state) {
                                if ($state) {
                                    $file = is_array($state) ? reset($state) : $state;
                                    $path = Storage::disk('originals')->path($file);
                                    
                                    if (file_exists($path)) {
                                        $mime = mime_content_type($path);
                                        $size = filesize($path);
                                        $originalName = basename($file);
                                        
                                        $type = match (true) {
                                            str_starts_with($mime, 'image/') => 'image',
                                            str_starts_with($mime, 'video/') => 'video',
                                            str_contains($mime, 'pdf') || str_contains($mime, 'presentation') || str_contains($mime, 'powerpoint') => 'document',
                                            default => 'other',
                                        };
                                        
                                        $set('type', $type);
                                        $set('mime_type', $mime);
                                        $set('size', $size);
                                        $set('original_name', $originalName);
                                        $set('storage_key_original', $file);
                                    }
                                }
                            })
                            ->columnSpanFull(),
                    ])
                    ->visibleOn('create'),
                
                Forms\Components\Section::make(__('File Information'))
                    ->schema([
                        Forms\Components\TextInput::make('original_name')
                            ->label(__('Original Name'))
                            ->disabled()
                            ->dehydrated(),
                        Forms\Components\Select::make('type')
                            ->options([
                                'image' => __('Image'),
                                'video' => __('Video'),
                                'document' => __('Document'),
                                'audio' => __('Audio'),
                                'other' => __('Other'),
                            ])
                            ->disabled()
                            ->dehydrated(),
                        Forms\Components\TextInput::make('mime_type')
                            ->label(__('MIME Type'))
                            ->disabled()
                            ->dehydrated(),
                        Forms\Components\TextInput::make('size')
                            ->label(__('Size (bytes)'))
                            ->disabled()
                            ->dehydrated(),
                        Forms\Components\Hidden::make('storage_key_original'),
                    ])
                    ->columns(2),

                Forms\Components\Section::make(__('Processing Status'))
                    ->schema([
                        Forms\Components\Select::make('status')
                            ->options([
                                'pending' => __('Pending'),
                                'processing' => __('Processing'),
                                'succeeded' => __('Succeeded'),
                                'failed' => __('Failed'),
                            ])
                            ->disabled()
                            ->dehydrated(false),
                        Forms\Components\Textarea::make('error_message')
                            ->label(__('Error Message'))
                            ->disabled()
                            ->visible(fn ($record) => $record?->status === 'failed'),
                        Forms\Components\TextInput::make('retry_count')
                            ->label(__('Retry Count'))
                            ->disabled(),
                    ])
                    ->visibleOn(['view', 'edit']),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('uuid')
                    ->label('UUID')
                    ->limit(8)
                    ->copyable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('original_name')
                    ->label(__('File Name'))
                    ->limit(30)
                    ->searchable(),
                Tables\Columns\TextColumn::make('type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'image' => 'success',
                        'video' => 'info',
                        'document' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('mime_type')
                    ->limit(20)
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('size')
                    ->formatStateUsing(function (int $state): string {
                        if ($state < 1024) return $state . ' B';
                        if ($state < 1048576) return number_format($state / 1024, 2) . ' KB';
                        return number_format($state / 1048576, 2) . ' MB';
                    }),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'succeeded' => 'success',
                        'processing' => 'info',
                        'pending' => 'warning',
                        'failed' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('variants_count')
                    ->counts('variants')
                    ->label(__('Variants')),
                Tables\Columns\TextColumn::make('contents_count')
                    ->counts('contents')
                    ->label(__('References')),
                Tables\Columns\TextColumn::make('uploader.name')
                    ->label(__('Uploaded By'))
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'image' => __('Image'),
                        'video' => __('Video'),
                        'document' => __('Document'),
                    ]),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => __('Pending'),
                        'processing' => __('Processing'),
                        'succeeded' => __('Succeeded'),
                        'failed' => __('Failed'),
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('retry')
                    ->label(__('Retry'))
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->visible(fn (MediaAsset $record): bool => $record->status === 'failed' && $record->canRetry())
                    ->action(function (MediaAsset $record): void {
                        $record->resetForRetry();
                        ProcessMediaAsset::dispatch($record);
                        
                        Notification::make()
                            ->title(__('Processing restarted'))
                            ->success()
                            ->send();
                    }),
                Tables\Actions\DeleteAction::make()
                    ->before(function (MediaAsset $record): void {
                        if ($record->isReferenced()) {
                            Notification::make()
                                ->title(__('Cannot delete'))
                                ->body(__('This media is still referenced by content items.'))
                                ->danger()
                                ->send();
                            
                            throw new \Exception('Media is referenced');
                        }
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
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
            'index' => Pages\ListMediaAssets::route('/'),
            'create' => Pages\CreateMediaAsset::route('/create'),
            'view' => Pages\ViewMediaAsset::route('/{record}'),
            'edit' => Pages\EditMediaAsset::route('/{record}/edit'),
        ];
    }
}
