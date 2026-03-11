<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecurityEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_type',
        'severity',
        'user_id',
        'ip_address',
        'user_agent',
        'url',
        'details',
        'resolved',
        'resolution_notes',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'details' => 'array',
            'resolved' => 'boolean',
            'resolved_at' => 'datetime',
        ];
    }

    public const SEVERITY_INFO = 'info';
    public const SEVERITY_WARNING = 'warning';
    public const SEVERITY_HIGH = 'high';
    public const SEVERITY_CRITICAL = 'critical';

    public const TYPE_LOGIN_FAILED = 'login_failed';
    public const TYPE_SIGNATURE_FAILED = 'signature_failed';
    public const TYPE_RATE_LIMIT = 'rate_limit';
    public const TYPE_SUSPICIOUS_CRAWL = 'suspicious_crawl';
    public const TYPE_BRUTE_FORCE = 'brute_force';
    public const TYPE_INVALID_TOKEN = 'invalid_token';
    public const TYPE_UNAUTHORIZED_ACCESS = 'unauthorized_access';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function log(
        string $eventType,
        string $severity = self::SEVERITY_INFO,
        ?array $details = null
    ): self {
        $user = auth()->user();
        $request = request();

        return self::create([
            'event_type' => $eventType,
            'severity' => $severity,
            'user_id' => $user?->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'url' => $request->fullUrl(),
            'details' => $details,
        ]);
    }

    public function resolve(string $notes = null): void
    {
        $this->update([
            'resolved' => true,
            'resolution_notes' => $notes,
            'resolved_at' => now(),
        ]);
    }

    public function scopeUnresolved($query)
    {
        return $query->where('resolved', false);
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('event_type', $type);
    }

    public function scopeOfSeverity($query, string $severity)
    {
        return $query->where('severity', $severity);
    }

    public function scopeFromIp($query, string $ip)
    {
        return $query->where('ip_address', $ip);
    }

    public function scopeRecent($query, int $hours = 24)
    {
        return $query->where('created_at', '>=', now()->subHours($hours));
    }

    public function isCritical(): bool
    {
        return $this->severity === self::SEVERITY_CRITICAL;
    }

    public function isHigh(): bool
    {
        return $this->severity === self::SEVERITY_HIGH;
    }
}
