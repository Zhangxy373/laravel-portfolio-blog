<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfileSectionI18n extends Model
{
    use HasFactory;

    protected $table = 'profile_section_i18n';

    protected $fillable = [
        'profile_section_id',
        'locale',
        'title',
        'subtitle',
        'content',
    ];

    public function profileSection(): BelongsTo
    {
        return $this->belongsTo(ProfileSection::class);
    }
}
