<?php

namespace App\Filament\Resources\ProfileSectionResource\Pages;

use App\Filament\Resources\ProfileSectionResource;
use App\Models\ProfileItem;
use App\Models\ProfileItemI18n;
use App\Models\ProfileSection;
use App\Models\ProfileSectionI18n;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateProfileSection extends CreateRecord
{
    protected static string $resource = ProfileSectionResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $items = $data['items_payload'] ?? [];
        unset($data['items_payload']);

        $section = ProfileSection::create([
            'section_type' => $data['section_type'],
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'visible' => (bool) ($data['visible'] ?? true),
        ]);

        $this->saveSectionTranslations($section, $data);
        $this->saveItems($section, $items);

        return $section;
    }

    private function saveSectionTranslations(ProfileSection $section, array $data): void
    {
        foreach (['zh-hans' => 'zh_hans', 'zh-hant' => 'zh_hant', 'en' => 'en'] as $locale => $suffix) {
            if (empty($data["title_{$suffix}"]) && empty($data["content_{$suffix}"])) {
                continue;
            }
            ProfileSectionI18n::updateOrCreate(
                ['profile_section_id' => $section->id, 'locale' => $locale],
                [
                    'title' => $data["title_{$suffix}"] ?? null,
                    'subtitle' => $data["subtitle_{$suffix}"] ?? null,
                    'content' => $data["content_{$suffix}"] ?? null,
                ]
            );
        }
    }

    private function saveItems(ProfileSection $section, array $items): void
    {
        foreach ($items as $index => $itemData) {
            $item = ProfileItem::create([
                'profile_section_id' => $section->id,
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

