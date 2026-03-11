<?php

namespace App\Filament\Resources\ContentResource\Pages;

use App\Filament\Resources\ContentResource;
use App\Models\Content;
use App\Models\ContentI18n;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateContent extends CreateRecord
{
    protected static string $resource = ContentResource::class;

    protected array $categoryIds = [];

    protected array $tagIds = [];

    protected array $seriesIds = [];

    protected function handleRecordCreation(array $data): Model
    {
        $translations = $data['translations'] ?? [];
        $this->categoryIds = array_values($data['categories'] ?? []);
        $this->tagIds = array_values($data['tags'] ?? []);
        $this->seriesIds = array_values($data['series'] ?? []);
        unset($data['translations'], $data['categories'], $data['tags'], $data['series']);

        $content = Content::create($data);

        foreach ($translations as $locale => $translationData) {
            if (!empty($translationData['title'])) {
                if (($translationData['body_format'] ?? 'html') === 'markdown' && isset($translationData['body_md'])) {
                    $translationData['body'] = $translationData['body_md'];
                }
                $payload = $this->sanitizeTranslationData($translationData);
                $payload['content_id'] = $content->id;
                $payload['locale'] = $locale;
                ContentI18n::create($payload);
            }
        }

        return $content;
    }

    protected function afterCreate(): void
    {
        $record = $this->getRecord();

        if (!$record) {
            return;
        }

        $record->categories()->sync($this->categoryIds);
        $record->tags()->sync($this->tagIds);
        $record->series()->sync($this->seriesIds);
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
