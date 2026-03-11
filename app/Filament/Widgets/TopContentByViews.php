<?php

namespace App\Filament\Widgets;

use App\Models\Content;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class TopContentByViews extends BaseWidget
{
    protected static ?string $heading = 'Top Content by Views';

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Content::query()
                    ->with(['translations', 'author'])
                    ->whereIn('type', ['post', 'portfolio'])
                    ->orderByDesc('views_count')
            )
            ->defaultPaginationPageOption(5)
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
                Tables\Columns\TextColumn::make('title')
                    ->label('Title')
                    ->getStateUsing(fn (Content $record) => $record->getTranslationOrFallback('en')?->title ?? '-')
                    ->limit(50)
                    ->searchable(),
                Tables\Columns\TextColumn::make('type')
                    ->label('Type')
                    ->badge()
                    ->color(fn (string $state) => $state === 'post' ? 'info' : 'success'),
                Tables\Columns\TextColumn::make('author.name')
                    ->label('Author')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('views_count')
                    ->label('Views')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('likes_count')
                    ->label('Likes')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('comments_count')
                    ->label('Comments')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Updated')
                    ->since()
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->label('Open')
                    ->url(function (Content $record): string {
                        $translation = $record->getTranslationOrFallback('en') ?? $record->getTranslationOrFallback();
                        if (!$translation) {
                            return '#';
                        }

                        $routeName = $record->type === 'portfolio' ? 'portfolio.show' : 'blog.show';

                        return route($routeName, [
                            'locale' => $translation->locale,
                            'slug' => $translation->slug,
                        ]);
                    })
                    ->openUrlInNewTab(),
            ]);
    }
}
