<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProfileSection extends Model
{
    use HasFactory;

    protected $fillable = [
        'section_type',
        'sort_order',
        'visible',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'visible' => 'boolean',
            'settings' => 'array',
        ];
    }

    public const TYPE_ABOUT = 'about';
    public const TYPE_EDUCATION = 'education';
    public const TYPE_EXPERIENCE = 'experience';
    public const TYPE_PROJECTS = 'projects';
    public const TYPE_PUBLICATIONS = 'publications';
    public const TYPE_AWARDS = 'awards';
    public const TYPE_SKILLS = 'skills';
    public const TYPE_CONTACT = 'contact';

    public function translations(): HasMany
    {
        return $this->hasMany(ProfileSectionI18n::class);
    }

    public function translation(string $locale = null): ?ProfileSectionI18n
    {
        $locale = $locale ?? app()->getLocale();
        return $this->translations->firstWhere('locale', strtolower($locale));
    }

    public function getTranslationOrFallback(string $locale = null): ?ProfileSectionI18n
    {
        $locale = $locale ?? app()->getLocale();
        $translation = $this->translation($locale);
        
        if (!$translation) {
            $defaultLocale = config('app.default_locale', 'zh-hans');
            $translation = $this->translation($defaultLocale);
        }
        
        return $translation;
    }

    public function items(): HasMany
    {
        return $this->hasMany(ProfileItem::class)->orderBy('sort_order');
    }

    public function visibleItems(): HasMany
    {
        return $this->hasMany(ProfileItem::class)
            ->where('visible', true)
            ->orderBy('sort_order');
    }

    public function scopeVisible($query)
    {
        return $query->where('visible', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order');
    }
}
