<?php

namespace App\Filament\Resources\ContentResource\RelationManagers;

use App\Jobs\ProcessMediaAsset;
use App\Models\MediaAsset;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaRelationManager extends RelationManager
{
    protected static string $relationship = 'media';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('collection')
                    ->options([
                        'default' => __('Default'),
                        'featured' => __('Featured Image'),
                        'gallery' => __('Gallery'),
                        'attachments' => __('Attachments'),
                    ])
                    ->default('default')
                    ->required(),
                Forms\Components\TextInput::make('sort_order')
                    ->numeric()
                    ->default(0),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('variants'))
            ->recordTitleAttribute('original_name')
            ->columns([
                Tables\Columns\Layout\Stack::make([
                    Tables\Columns\ImageColumn::make('preview')
                        ->label('')
                        ->getStateUsing(function (MediaAsset $record): ?string {
                            if ($record->type !== 'image') {
                                return null;
                            }
                            $variant = $record->variants->firstWhere('variant_type', 'thumb')
                                      ?? $record->variants->first();
                            if (!$variant) {
                                return null;
                            }
                            return $record->getSignedUrl($variant->variant_type);
                        })
                        ->height(80)
                        ->width(80)
                        ->defaultImageUrl(fn (MediaAsset $record) => match ($record->type) {
                            'video' => 'data:image/svg+xml,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="#6366f1"><path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2zm6 4.5v7l6-3.5-6-3.5z"/></svg>'),
                            'document' => 'data:image/svg+xml,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="#ef4444"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6zm4 18H6V4h7v5h5v11z"/></svg>'),
                            default => 'data:image/svg+xml,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="#9ca3af"><path d="M19 5v14H5V5h14m0-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2zm-4.86 8.86l-3 3.87L9 13.14 6 17h12l-3.86-5.14z"/></svg>'),
                        })
                        ->extraImgAttributes(['class' => 'rounded-lg object-cover']),
                ])->space(2),
                Tables\Columns\TextColumn::make('original_name')
                    ->label(__('File Name'))
                    ->limit(25)
                    ->tooltip(fn (MediaAsset $record) => $record->original_name)
                    ->searchable(),
                Tables\Columns\TextColumn::make('type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'image' => 'success',
                        'video' => 'info',
                        'document' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('size')
                    ->formatStateUsing(function (int $state): string {
                        if ($state < 1024) return $state . ' B';
                        if ($state < 1048576) return number_format($state / 1024, 1) . ' KB';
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
                Tables\Columns\SelectColumn::make('pivot.collection')
                    ->label(__('Collection'))
                    ->options([
                        'default' => __('Default'),
                        'featured' => __('Featured'),
                        'gallery' => __('Gallery'),
                        'attachments' => __('Attachments'),
                    ]),
                Tables\Columns\TextInputColumn::make('pivot.sort_order')
                    ->label(__('Order'))
                    ->rules(['integer', 'min:0']),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'image' => __('Image'),
                        'video' => __('Video'),
                        'document' => __('Document'),
                    ]),
                Tables\Filters\SelectFilter::make('pivot.collection')
                    ->label(__('Collection'))
                    ->options([
                        'default' => __('Default'),
                        'featured' => __('Featured'),
                        'gallery' => __('Gallery'),
                        'attachments' => __('Attachments'),
                    ]),
            ])
            ->headerActions([
                Tables\Actions\Action::make('upload')
                    ->label(__('Upload New'))
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('primary')
                    ->form([
                        Forms\Components\FileUpload::make('files')
                            ->label(__('Files'))
                            ->multiple()
                            ->disk('originals')
                            ->directory('uploads')
                            ->visibility('private')
                            ->maxSize(102400)
                            ->maxFiles(20)
                            ->acceptedFileTypes([
                                'image/*',
                                'video/*',
                                'application/pdf',
                                'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                                'application/vnd.ms-powerpoint',
                            ])
                            ->required()
                            ->reorderable()
                            ->appendFiles()
                            ->imagePreviewHeight('150')
                            ->panelLayout('grid')
                            ->columnSpanFull(),
                        Forms\Components\Select::make('collection')
                            ->label(__('Collection'))
                            ->options([
                                'default' => __('Default'),
                                'featured' => __('Featured Image'),
                                'gallery' => __('Gallery'),
                                'attachments' => __('Attachments'),
                            ])
                            ->default('gallery')
                            ->required(),
                    ])
                    ->action(function (array $data, RelationManager $livewire): void {
                        $files = $data['files'] ?? [];
                        $collection = $data['collection'] ?? 'default';
                        $content = $livewire->getOwnerRecord();
                        $sortOrder = $content->media()->max('content_media.sort_order') ?? 0;

                        foreach ($files as $index => $file) {
                            $path = Storage::disk('originals')->path($file);
                            
                            if (!file_exists($path)) {
                                continue;
                            }

                            $mime = mime_content_type($path);
                            $size = filesize($path);
                            $originalName = basename($file);
                            
                            $type = match (true) {
                                str_starts_with($mime, 'image/') => 'image',
                                str_starts_with($mime, 'video/') => 'video',
                                str_contains($mime, 'pdf') || str_contains($mime, 'presentation') || str_contains($mime, 'powerpoint') => 'document',
                                default => 'other',
                            };

                            $mediaAsset = MediaAsset::create([
                                'uuid' => (string) Str::uuid(),
                                'type' => $type,
                                'original_name' => $originalName,
                                'mime_type' => $mime,
                                'size' => $size,
                                'storage_key_original' => $file,
                                'disk' => 'originals',
                                'status' => 'pending',
                                'uploaded_by' => auth()->id(),
                            ]);

                            $content->media()->attach($mediaAsset->id, [
                                'collection' => $collection,
                                'sort_order' => $sortOrder + $index + 1,
                            ]);

                            ProcessMediaAsset::dispatch($mediaAsset);
                        }

                        Notification::make()
                            ->title(__('Files uploaded'))
                            ->body(__(':count files have been uploaded and are being processed.', ['count' => count($files)]))
                            ->success()
                            ->send();
                    }),
                Tables\Actions\AttachAction::make()
                    ->label(__('Attach Existing'))
                    ->preloadRecordSelect()
                    ->recordSelectSearchColumns(['original_name', 'uuid'])
                    ->form(fn (Tables\Actions\AttachAction $action): array => [
                        $action->getRecordSelect()
                            ->label(__('Select Media'))
                            ->getOptionLabelFromRecordUsing(fn (MediaAsset $record): string => 
                                $record->original_name . ' (' . $record->type . ')'
                            ),
                        Forms\Components\Select::make('collection')
                            ->options([
                                'default' => __('Default'),
                                'featured' => __('Featured Image'),
                                'gallery' => __('Gallery'),
                                'attachments' => __('Attachments'),
                            ])
                            ->default('default')
                            ->required(),
                        Forms\Components\TextInput::make('sort_order')
                            ->numeric()
                            ->default(fn (RelationManager $livewire) => 
                                ($livewire->getOwnerRecord()->media()->max('content_media.sort_order') ?? 0) + 1
                            ),
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('preview')
                    ->label(__('Preview'))
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->modalHeading(fn (MediaAsset $record) => $record->original_name)
                    ->modalContent(fn (MediaAsset $record) => view('filament.resources.media-preview', ['media' => $record]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('Close')),
                Tables\Actions\Action::make('setFeatured')
                    ->label(__('Set as Featured'))
                    ->icon('heroicon-o-star')
                    ->color('warning')
                    ->visible(fn (MediaAsset $record) => $record->type === 'image')
                    ->action(function (MediaAsset $record, RelationManager $livewire): void {
                        $content = $livewire->getOwnerRecord();
                        
                        $content->media()->updateExistingPivot($record->id, [
                            'collection' => 'featured',
                            'sort_order' => 0,
                        ]);

                        Notification::make()
                            ->title(__('Featured image set'))
                            ->success()
                            ->send();
                    }),
                Tables\Actions\DetachAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DetachBulkAction::make(),
                    Tables\Actions\BulkAction::make('setCollection')
                        ->label(__('Set Collection'))
                        ->icon('heroicon-o-folder')
                        ->form([
                            Forms\Components\Select::make('collection')
                                ->label(__('Collection'))
                                ->options([
                                    'default' => __('Default'),
                                    'featured' => __('Featured'),
                                    'gallery' => __('Gallery'),
                                    'attachments' => __('Attachments'),
                                ])
                                ->required(),
                        ])
                        ->action(function (array $data, \Illuminate\Support\Collection $records, RelationManager $livewire): void {
                            $content = $livewire->getOwnerRecord();
                            foreach ($records as $record) {
                                $content->media()->updateExistingPivot($record->id, [
                                    'collection' => $data['collection'],
                                ]);
                            }
                            
                            Notification::make()
                                ->title(__('Collection updated'))
                                ->success()
                                ->send();
                        }),
                ]),
            ])
            ->reorderable('pivot.sort_order')
            ->defaultSort('pivot.sort_order', 'asc');
    }
}
