<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_id',
        'sort_order',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(CategoryI18n::class);
    }

    public function translation(string $locale = null): ?CategoryI18n
    {
        $locale = $locale ?? app()->getLocale();
        return $this->translations->firstWhere('locale', strtolower($locale));
    }

    public function getTranslationOrFallback(string $locale = null): ?CategoryI18n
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
        return $this->belongsToMany(Content::class, 'content_category');
    }

    public function scopeRoots($query)
    {
        return $query->whereNull('parent_id');
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order');
    }
}
