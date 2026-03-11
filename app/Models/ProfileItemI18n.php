<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfileItemI18n extends Model
{
    use HasFactory;

    protected $table = 'profile_item_i18n';

    protected $fillable = [
        'profile_item_id',
        'locale',
        'title',
        'subtitle',
        'organization',
        'location',
        'description',
        'highlights',
    ];

    protected function casts(): array
    {
        return [
            'highlights' => 'array',
        ];
    }

    public function profileItem(): BelongsTo
    {
        return $this->belongsTo(ProfileItem::class);
    }
}
