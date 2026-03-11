<?php

namespace App\Filament\Resources\ContentResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class TranslationsRelationManager extends RelationManager
{
    protected static string $relationship = 'translations';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('locale')
                    ->options([
                        'zh-hans' => __('Simplified Chinese'),
                        'zh-hant' => __('Traditional Chinese'),
                        'en' => __('English'),
                    ])
                    ->required()
                    ->native(false),
                Forms\Components\TextInput::make('title')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('slug')
                    ->maxLength(100)
                    ->alphaDash(),
                Forms\Components\Select::make('status')
                    ->options([
                        'draft' => __('Draft'),
                        'published' => __('Published'),
                        'archived' => __('Archived'),
                    ])
                    ->default('draft')
                    ->required()
                    ->native(false),
                Forms\Components\DateTimePicker::make('published_at')
                    ->nullable(),
                Forms\Components\Textarea::make('excerpt')
                    ->rows(3)
                    ->columnSpanFull(),
                Forms\Components\RichEditor::make('body')
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('seo_title')
                    ->maxLength(70),
                Forms\Components\Textarea::make('seo_description')
                    ->maxLength(160)
                    ->rows(2),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                Tables\Columns\TextColumn::make('locale')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'zh-hans' => 'success',
                        'zh-hant' => 'info',
                        'en' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('title')
                    ->limit(40),
                Tables\Columns\TextColumn::make('slug')
                    ->limit(30),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'published' => 'success',
                        'draft' => 'warning',
                        'archived' => 'gray',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('published_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
                Tables\Actions\Action::make('copy_translation')
                    ->label(__('Copy from another language'))
                    ->form([
                        Forms\Components\Select::make('source_locale')
                            ->label(__('Source Language'))
                            ->options([
                                'zh-hans' => __('Simplified Chinese'),
                                'zh-hant' => __('Traditional Chinese'),
                                'en' => __('English'),
                            ])
                            ->required(),
                        Forms\Components\Select::make('target_locale')
                            ->label(__('Target Language'))
                            ->options([
                                'zh-hans' => __('Simplified Chinese'),
                                'zh-hant' => __('Traditional Chinese'),
                                'en' => __('English'),
                            ])
                            ->required(),
                    ])
                    ->action(function (array $data, RelationManager $livewire): void {
                        $content = $livewire->getOwnerRecord();
                        $source = $content->translation($data['source_locale']);

                        if (!$source) {
                            return;
                        }

                        $content->translations()->updateOrCreate(
                            ['locale' => $data['target_locale']],
                            [
                                'title' => $source->title,
                                'excerpt' => $source->excerpt,
                                'body' => $source->body,
                                'status' => 'draft',
                            ]
                        );
                    }),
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
