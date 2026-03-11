<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProfileSectionResource\Pages;
use App\Models\ProfileSection;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ProfileSectionResource extends Resource
{
    protected static ?string $model = ProfileSection::class;

    protected static ?string $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationGroup = 'Content';

    protected static ?int $navigationSort = 2;

    public static function getNavigationLabel(): string
    {
        return __('Profile Sections');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make(__('Section'))
                ->schema([
                    Forms\Components\Select::make('section_type')
                        ->options([
                            'about' => __('About'),
                            'education' => __('Education'),
                            'experience' => __('Experience'),
                            'publications' => __('Publications'),
                            'awards' => __('Awards'),
                            'projects' => __('Projects'),
                            'skills' => __('Skills'),
                            'contact' => __('Contact'),
                        ])
                        ->required(),
                    Forms\Components\TextInput::make('sort_order')->numeric()->default(0)->required(),
                    Forms\Components\Toggle::make('visible')->default(true),
                ])
                ->columns(3),
            Forms\Components\Tabs::make('section_translations')
                ->tabs([
                    Forms\Components\Tabs\Tab::make(__('Simplified Chinese'))
                        ->schema(static::translationSchema('zh_hans')),
                    Forms\Components\Tabs\Tab::make(__('Traditional Chinese'))
                        ->schema(static::translationSchema('zh_hant')),
                    Forms\Components\Tabs\Tab::make(__('English'))
                        ->schema(static::translationSchema('en')),
                ])
                ->columnSpanFull(),
            Forms\Components\Repeater::make('items_payload')
                ->label(__('Items'))
                ->schema([
                    Forms\Components\Grid::make(3)->schema([
                        Forms\Components\TextInput::make('item_type')->required(),
                        Forms\Components\TextInput::make('sort_order')->numeric()->default(0)->required(),
                        Forms\Components\Toggle::make('visible')->default(true),
                        Forms\Components\DatePicker::make('start_date'),
                        Forms\Components\DatePicker::make('end_date'),
                        Forms\Components\Toggle::make('is_current')->default(false),
                        Forms\Components\TextInput::make('url')->url(),
                        Forms\Components\TextInput::make('icon'),
                    ]),
                    Forms\Components\Tabs::make('item_translations')
                        ->tabs([
                            Forms\Components\Tabs\Tab::make(__('Simplified Chinese'))
                                ->schema(static::itemTranslationSchema('zh_hans')),
                            Forms\Components\Tabs\Tab::make(__('Traditional Chinese'))
                                ->schema(static::itemTranslationSchema('zh_hant')),
                            Forms\Components\Tabs\Tab::make(__('English'))
                                ->schema(static::itemTranslationSchema('en')),
                        ]),
                ])
                ->reorderableWithButtons()
                ->addActionLabel(__('Add Item'))
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->sortable(),
                Tables\Columns\TextColumn::make('section_type')->badge()->sortable(),
                Tables\Columns\TextColumn::make('sort_order')->sortable(),
                Tables\Columns\IconColumn::make('visible')->boolean(),
                Tables\Columns\TextColumn::make('updated_at')->dateTime()->sortable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->defaultSort('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProfileSections::route('/'),
            'create' => Pages\CreateProfileSection::route('/create'),
            'edit' => Pages\EditProfileSection::route('/{record}/edit'),
        ];
    }

    protected static function translationSchema(string $suffix): array
    {
        return [
            Forms\Components\TextInput::make("title_{$suffix}")->label(__('Title')),
            Forms\Components\TextInput::make("subtitle_{$suffix}")->label(__('Subtitle')),
            Forms\Components\RichEditor::make("content_{$suffix}")->label(__('Content')),
        ];
    }

    protected static function itemTranslationSchema(string $suffix): array
    {
        return [
            Forms\Components\TextInput::make("title_{$suffix}")->label(__('Title')),
            Forms\Components\TextInput::make("subtitle_{$suffix}")->label(__('Subtitle')),
            Forms\Components\TextInput::make("organization_{$suffix}")->label(__('Organization')),
            Forms\Components\TextInput::make("location_{$suffix}")->label(__('Location')),
            Forms\Components\Textarea::make("description_{$suffix}")->label(__('Description'))->rows(2),
        ];
    }
}
