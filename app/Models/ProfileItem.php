<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProfileItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'profile_section_id',
        'item_type',
        'start_date',
        'end_date',
        'is_current',
        'url',
        'icon',
        'sort_order',
        'visible',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_current' => 'boolean',
            'visible' => 'boolean',
            'metadata' => 'array',
        ];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(ProfileSection::class, 'profile_section_id');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(ProfileItemI18n::class);
    }

    public function translation(string $locale = null): ?ProfileItemI18n
    {
        $locale = $locale ?? app()->getLocale();
        return $this->translations->firstWhere('locale', strtolower($locale));
    }

    public function getTranslationOrFallback(string $locale = null): ?ProfileItemI18n
    {
        $locale = $locale ?? app()->getLocale();
        $translation = $this->translation($locale);
        
        if (!$translation) {
            $defaultLocale = config('app.default_locale', 'zh-hans');
            $translation = $this->translation($defaultLocale);
        }
        
        return $translation;
    }

    public function scopeVisible($query)
    {
        return $query->where('visible', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order');
    }

    public function getDateRange(): string
    {
        $start = $this->start_date?->format('Y.m');
        $end = $this->is_current ? __('Present') : $this->end_date?->format('Y.m');
        
        if ($start && $end) {
            return "{$start} - {$end}";
        }
        
        return $start ?? $end ?? '';
    }
}
