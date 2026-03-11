<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Token extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'token_hash',
        'type',
        'expires_at',
        'used_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function generate(User $user, string $type, int $expiryHours = 24, array $metadata = []): array
    {
        $token = Str::random(64);
        $tokenHash = hash('sha256', $token);

        $model = self::create([
            'user_id' => $user->id,
            'token_hash' => $tokenHash,
            'type' => $type,
            'expires_at' => now()->addHours($expiryHours),
            'metadata' => $metadata,
        ]);

        return [
            'token' => $token,
            'model' => $model,
        ];
    }

    public static function findByToken(string $token, string $type): ?self
    {
        $tokenHash = hash('sha256', $token);
        
        return self::where('token_hash', $tokenHash)
            ->where('type', $type)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->first();
    }

    public function isValid(): bool
    {
        return $this->used_at === null && $this->expires_at > now();
    }

    public function markAsUsed(): void
    {
        $this->update(['used_at' => now()]);
    }

    public function scopeValid($query)
    {
        return $query->whereNull('used_at')
            ->where('expires_at', '>', now());
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }
}
