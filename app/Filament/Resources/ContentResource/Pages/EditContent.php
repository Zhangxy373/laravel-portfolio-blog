<?php

namespace App\Filament\Resources\ContentResource\Pages;

use App\Filament\Resources\ContentResource;
use App\Models\ContentI18n;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditContent extends EditRecord
{
    protected static string $resource = ContentResource::class;

    protected array $categoryIds = [];

    protected array $tagIds = [];

    protected array $seriesIds = [];

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
            Actions\ForceDeleteAction::make(),
            Actions\RestoreAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();
        $translations = [];

        foreach ($record->translations as $translation) {
            $arr = [
                'locale' => $translation->locale,
                'title' => $translation->title,
                'slug' => $translation->slug,
                'status' => $translation->status,
                'published_at' => $translation->published_at,
                'excerpt' => $translation->excerpt,
                'body' => $translation->body,
                'body_format' => $translation->body_format ?? 'html',
                'seo_title' => $translation->seo_title,
                'seo_description' => $translation->seo_description,
                'seo_image' => $translation->seo_image,
            ];
            if (($arr['body_format'] ?? 'html') === 'markdown') {
                $arr['body_md'] = $arr['body'];
            }
            $translations[$translation->locale] = $arr;
        }

        $data['translations'] = $translations;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $translations = $data['translations'] ?? [];
        $this->categoryIds = array_values($data['categories'] ?? []);
        $this->tagIds = array_values($data['tags'] ?? []);
        $this->seriesIds = array_values($data['series'] ?? []);
        unset($data['translations'], $data['categories'], $data['tags'], $data['series']);

        foreach ($translations as $locale => $translationData) {
            if (!empty($translationData['title'])) {
                if (($translationData['body_format'] ?? 'html') === 'markdown' && isset($translationData['body_md'])) {
                    $translationData['body'] = $translationData['body_md'];
                }
                $payload = $this->sanitizeTranslationData($translationData);
                ContentI18n::updateOrCreate(
                    [
                        'content_id' => $this->record->id,
                        'locale' => $locale,
                    ],
                    $payload
                );
            }
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $this->record->categories()->sync($this->categoryIds);
        $this->record->tags()->sync($this->tagIds);
        $this->record->series()->sync($this->seriesIds);
    }

    private function sanitizeTranslationData(array $translationData): array
    {
        return [
            'locale' => $translationData['locale'] ?? null,
            'title' => $translationData['title'] ?? null,
            'slug' => $translationData['slug'] ?? null,
            'status' => $translationData['status'] ?? 'draft',
            'published_at' => $translationData['published_at'] ?? null,
            'excerpt' => $translationData['excerpt'] ?? null,
            'body' => $translationData['body'] ?? null,
            'body_format' => $translationData['body_format'] ?? 'html',
            'seo_title' => $translationData['seo_title'] ?? null,
            'seo_description' => $translationData['seo_description'] ?? null,
            'seo_image' => $translationData['seo_image'] ?? null,
        ];
    }
}
