<?php

namespace App\Filament\Resources\ProfileSectionResource\Pages;

use App\Filament\Resources\ProfileSectionResource;
use App\Models\ProfileItem;
use App\Models\ProfileItemI18n;
use App\Models\ProfileSectionI18n;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditProfileSection extends EditRecord
{
    protected static string $resource = ProfileSectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->record->load(['translations', 'items.translations']);

        foreach (['zh-hans' => 'zh_hans', 'zh-hant' => 'zh_hant', 'en' => 'en'] as $locale => $suffix) {
            $t = $record->translations->firstWhere('locale', $locale);
            $data["title_{$suffix}"] = $t?->title;
            $data["subtitle_{$suffix}"] = $t?->subtitle;
            $data["content_{$suffix}"] = $t?->content;
        }

        $data['items_payload'] = $record->items->map(function (ProfileItem $item) {
            $row = [
                'item_type' => $item->item_type,
                'start_date' => $item->start_date?->format('Y-m-d'),
                'end_date' => $item->end_date?->format('Y-m-d'),
                'is_current' => $item->is_current,
                'url' => $item->url,
                'icon' => $item->icon,
                'sort_order' => $item->sort_order,
                'visible' => $item->visible,
            ];

            foreach (['zh-hans' => 'zh_hans', 'zh-hant' => 'zh_hant', 'en' => 'en'] as $locale => $suffix) {
                $t = $item->translations->firstWhere('locale', $locale);
                $row["title_{$suffix}"] = $t?->title;
                $row["subtitle_{$suffix}"] = $t?->subtitle;
                $row["organization_{$suffix}"] = $t?->organization;
                $row["location_{$suffix}"] = $t?->location;
                $row["description_{$suffix}"] = $t?->description;
            }

            return $row;
        })->toArray();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $items = $data['items_payload'] ?? [];
        unset($data['items_payload']);

        foreach (['zh-hans' => 'zh_hans', 'zh-hant' => 'zh_hant', 'en' => 'en'] as $locale => $suffix) {
            if (empty($data["title_{$suffix}"]) && empty($data["content_{$suffix}"])) {
                continue;
            }
            ProfileSectionI18n::updateOrCreate(
                ['profile_section_id' => $this->record->id, 'locale' => $locale],
                [
                    'title' => $data["title_{$suffix}"] ?? null,
                    'subtitle' => $data["subtitle_{$suffix}"] ?? null,
                    'content' => $data["content_{$suffix}"] ?? null,
                ]
            );
        }

        $this->record->items()->delete();
        $this->saveItems($items);

        unset(
            $data['title_zh_hans'],
            $data['subtitle_zh_hans'],
            $data['content_zh_hans'],
            $data['title_zh_hant'],
            $data['subtitle_zh_hant'],
            $data['content_zh_hant'],
            $data['title_en'],
            $data['subtitle_en'],
            $data['content_en'],
        );

        return $data;
    }

    private function saveItems(array $items): void
    {
        foreach ($items as $index => $itemData) {
            $item = ProfileItem::create([
                'profile_section_id' => $this->record->id,
                'item_type' => $itemData['item_type'] ?? 'item',
                'start_date' => $itemData['start_date'] ?? null,
                'end_date' => $itemData['end_date'] ?? null,
                'is_current' => (bool) ($itemData['is_current'] ?? false),
                'url' => $itemData['url'] ?? null,
                'icon' => $itemData['icon'] ?? null,
                'sort_order' => (int) ($itemData['sort_order'] ?? $index),
                'visible' => (bool) ($itemData['visible'] ?? true),
            ]);

            foreach (['zh-hans' => 'zh_hans', 'zh-hant' => 'zh_hant', 'en' => 'en'] as $locale => $suffix) {
                if (empty($itemData["title_{$suffix}"]) && empty($itemData["description_{$suffix}"])) {
                    continue;
                }
                ProfileItemI18n::updateOrCreate(
                    ['profile_item_id' => $item->id, 'locale' => $locale],
                    [
                        'title' => $itemData["title_{$suffix}"] ?? '',
                        'subtitle' => $itemData["subtitle_{$suffix}"] ?? null,
                        'organization' => $itemData["organization_{$suffix}"] ?? null,
                        'location' => $itemData["location_{$suffix}"] ?? null,
                        'description' => $itemData["description_{$suffix}"] ?? null,
                    ]
                );
            }
        }
    }
}

