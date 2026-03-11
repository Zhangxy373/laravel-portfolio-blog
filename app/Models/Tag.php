<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tag extends Model
{
    use HasFactory;

    protected $fillable = [];

    public function translations(): HasMany
    {
        return $this->hasMany(TagI18n::class);
    }

    public function translation(string $locale = null): ?TagI18n
    {
        $locale = $locale ?? app()->getLocale();
        return $this->translations->firstWhere('locale', strtolower($locale));
    }

    public function getTranslationOrFallback(string $locale = null): ?TagI18n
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
        return $this->belongsToMany(Content::class, 'content_tag');
    }
}
