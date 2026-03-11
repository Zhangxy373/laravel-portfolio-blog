<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ContentResource\Pages;
use App\Filament\Resources\ContentResource\RelationManagers;
use App\Models\Content;
use App\Models\Tag;
use App\Models\TagI18n;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;

class ContentResource extends Resource
{
    protected static ?string $model = Content::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'Content';

    protected static ?int $navigationSort = 1;

    public static function getNavigationLabel(): string
    {
        return __('Contents');
    }

    public static function getModelLabel(): string
    {
        return __('Content');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Tabs::make('Content')
                    ->tabs([
                        Forms\Components\Tabs\Tab::make(__('General'))
                            ->schema([
                                Forms\Components\Select::make('type')
                                    ->options([
                                        'post' => __('Blog Post'),
                                        'portfolio' => __('Portfolio'),
                                        'page' => __('Page'),
                                    ])
                                    ->required()
                                    ->native(false),
                                Forms\Components\Select::make('visibility')
                                    ->options([
                                        'public' => __('Public'),
                                        'login' => __('Login Required'),
                                        'private' => __('Private'),
                                    ])
                                    ->required()
                                    ->default('public')
                                    ->native(false),
                                Forms\Components\Toggle::make('pinned')
                                    ->label(__('Pinned')),
                                Forms\Components\Toggle::make('featured')
                                    ->label(__('Featured')),
                                Forms\Components\Select::make('author_id')
                                    ->relationship('author', 'name')
                                    ->searchable()
                                    ->default(auth()->id()),
                            ])->columns(2),

                        Forms\Components\Tabs\Tab::make(__('Simplified Chinese'))
                            ->schema(static::getTranslationFormSchema('zh-hans')),

                        Forms\Components\Tabs\Tab::make(__('Traditional Chinese'))
                            ->schema(static::getTranslationFormSchema('zh-hant')),

                        Forms\Components\Tabs\Tab::make(__('English'))
                            ->schema(static::getTranslationFormSchema('en')),

                        Forms\Components\Tabs\Tab::make(__('Categories & Tags'))
                            ->schema([
                                Forms\Components\Select::make('categories')
                                    ->relationship('categories', 'id')
                                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->getTranslationOrFallback()?->name ?? "Category #{$record->id}")
                                    ->multiple()
                                    ->searchable(),
                                Forms\Components\Select::make('tags')
                                    ->relationship('tags', 'id')
                                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->getTranslationOrFallback()?->name ?? "Tag #{$record->id}")
                                    ->multiple()
                                    ->searchable()
                                    ->createOptionForm([
                                        Forms\Components\TextInput::make('name_zh_hans')
                                            ->label(__('Tag Name (Simplified Chinese)'))
                                            ->required(),
                                        Forms\Components\TextInput::make('name_zh_hant')
                                            ->label(__('Tag Name (Traditional Chinese)')),
                                        Forms\Components\TextInput::make('name_en')
                                            ->label(__('Tag Name (English)')),
                                    ])
                                    ->createOptionUsing(function (array $data): int {
                                        $tag = Tag::create();

                                        $localeMap = [
                                            'zh-hans' => 'name_zh_hans',
                                            'zh-hant' => 'name_zh_hant',
                                            'en' => 'name_en',
                                        ];

                                        foreach ($localeMap as $locale => $field) {
                                            if (empty($data[$field])) {
                                                continue;
                                            }

                                            $slug = Str::slug($data[$field]);
                                            if ($slug === '') {
                                                $slug = Str::lower(Str::random(10));
                                            }
                                            $uniqueSlug = $slug;
                                            $suffix = 1;
                                            while (TagI18n::where('locale', $locale)->where('slug', $uniqueSlug)->exists()) {
                                                $uniqueSlug = $slug . '-' . $suffix;
                                                $suffix++;
                                            }

                                            TagI18n::create([
                                                'tag_id' => $tag->id,
                                                'locale' => $locale,
                                                'name' => $data[$field],
                                                'slug' => $uniqueSlug,
                                            ]);
                                        }

                                        return $tag->id;
                                    }),
                                Forms\Components\Select::make('series')
                                    ->relationship('series', 'id')
                                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->getTranslationOrFallback()?->name ?? "Series #{$record->id}")
                                    ->multiple()
                                    ->searchable(),
                            ]),

                        Forms\Components\Tabs\Tab::make(__('Media'))
                            ->schema([
                                Forms\Components\Placeholder::make('media_info')
                                    ->label('')
                                    ->content(__('Manage media attachments in the Media tab after saving.')),
                                Forms\Components\Placeholder::make('media_usage')
                                    ->label(__('Media collections'))
                                    ->content(__('Featured = cover image for cards and detail. Gallery = image set or slideshow. Attachments = PDF, PPT or other files for download or embed.')),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    protected static function getTranslationFormSchema(string $locale): array
    {
        $prefix = "translations.{$locale}.";

        return [
            Forms\Components\Hidden::make("{$prefix}locale")
                ->default($locale),
            Forms\Components\TextInput::make("{$prefix}title")
                ->label(__('Title'))
                ->maxLength(255),
            Forms\Components\TextInput::make("{$prefix}slug")
                ->label(__('Slug'))
                ->maxLength(100)
                ->alphaDash(),
            Forms\Components\Select::make("{$prefix}status")
                ->label(__('Status'))
                ->options([
                    'draft' => __('Draft'),
                    'published' => __('Published'),
                    'archived' => __('Archived'),
                ])
                ->default('draft')
                ->native(false),
            Forms\Components\DateTimePicker::make("{$prefix}published_at")
                ->label(__('Publish At'))
                ->nullable(),
            Forms\Components\Textarea::make("{$prefix}excerpt")
                ->label(__('Excerpt'))
                ->rows(3),
            Forms\Components\Select::make("{$prefix}body_format")
                ->label(__('Content format'))
                ->options([
                    'html' => __('Rich text (HTML)'),
                    'markdown' => __('Markdown'),
                ])
                ->default('html')
                ->live()
                ->native(false),
            Forms\Components\MarkdownEditor::make("{$prefix}body_md")
                ->label(__('Content'))
                ->toolbarButtons([
                    'bold',
                    'italic',
                    'strike',
                    'link',
                    'bulletList',
                    'orderedList',
                    'codeBlock',
                    'blockquote',
                    'heading',
                    'table',
                    'attachFiles',
                    'undo',
                    'redo',
                ])
                ->visible(fn ($get) => ($get("{$prefix}body_format") ?? 'html') === 'markdown')
                ->columnSpanFull(),
            Forms\Components\RichEditor::make("{$prefix}body")
                ->label(__('Content'))
                ->toolbarButtons([
                    'bold',
                    'italic',
                    'underline',
                    'strike',
                    'link',
                    'orderedList',
                    'bulletList',
                    'h2',
                    'h3',
                    'blockquote',
                    'codeBlock',
                    'attachFiles',
                ])
                ->visible(fn ($get) => ($get("{$prefix}body_format") ?? 'html') !== 'markdown')
                ->columnSpanFull(),
            Forms\Components\Section::make(__('SEO'))
                ->schema([
                    Forms\Components\TextInput::make("{$prefix}seo_title")
                        ->label(__('SEO Title'))
                        ->maxLength(70),
                    Forms\Components\Textarea::make("{$prefix}seo_description")
                        ->label(__('SEO Description'))
                        ->maxLength(160)
                        ->rows(2),
                ])
                ->collapsed(),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->sortable(),
                Tables\Columns\TextColumn::make('type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'post' => 'info',
                        'portfolio' => 'success',
                        'page' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('title')
                    ->label(__('Title'))
                    ->getStateUsing(fn ($record) => $record->getTranslationOrFallback()?->title ?? '-')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('translations', function ($q) use ($search) {
                            $q->where('title', 'like', "%{$search}%");
                        });
                    })
                    ->limit(50),
                Tables\Columns\TextColumn::make('translations_count')
                    ->label(__('Languages'))
                    ->getStateUsing(function ($record) {
                        $locales = config('app.supported_locales');
                        $completed = $record->getCompletedLocales();
                        $badges = [];

                        foreach ($locales as $code => $info) {
                            $badges[] = in_array($code, $completed, true) ? "DONE {$code}" : "TODO {$code}";
                        }

                        return implode(' | ', $badges);
                    }),
                Tables\Columns\IconColumn::make('pinned')
                    ->boolean(),
                Tables\Columns\IconColumn::make('featured')
                    ->boolean(),
                Tables\Columns\TextColumn::make('visibility')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'public' => 'success',
                        'login' => 'warning',
                        'private' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('views_count')
                    ->label(__('Views'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('author.name')
                    ->label(__('Author'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'post' => __('Blog Post'),
                        'portfolio' => __('Portfolio'),
                        'page' => __('Page'),
                    ]),
                Tables\Filters\SelectFilter::make('visibility')
                    ->options([
                        'public' => __('Public'),
                        'login' => __('Login Required'),
                        'private' => __('Private'),
                    ]),
                Tables\Filters\TernaryFilter::make('pinned'),
                Tables\Filters\TernaryFilter::make('featured'),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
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
            RelationManagers\TranslationsRelationManager::class,
            RelationManagers\MediaRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListContents::route('/'),
            'create' => Pages\CreateContent::route('/create'),
            'view' => Pages\ViewContent::route('/{record}'),
            'edit' => Pages\EditContent::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ])
            ->with(['translations', 'author']);
    }
}
