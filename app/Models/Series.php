<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Series extends Model
{
    use HasFactory;

    protected $fillable = [
        'sort_order',
    ];

    public function translations(): HasMany
    {
        return $this->hasMany(SeriesI18n::class);
    }

    public function translation(string $locale = null): ?SeriesI18n
    {
        $locale = $locale ?? app()->getLocale();
        return $this->translations->firstWhere('locale', strtolower($locale));
    }

    public function getTranslationOrFallback(string $locale = null): ?SeriesI18n
    {
        $locale = $locale ?? app()->getLocale();
        $translation = $this->translation($locale);
        
        if (!$translation) {
            $defaultLocale = config('app.default_locale', 'zh-hans');
            $translation = $this->translation($defaultLocale);
        }
        
        return $translation;
    }

    public function contents(): BelongsToMany
    {
        return $this->belongsToMany(Content::class, 'content_series')
            ->withPivot('order')
            ->orderByPivot('order');
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order');
    }
}
