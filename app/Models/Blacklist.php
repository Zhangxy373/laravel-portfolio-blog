<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Blacklist extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'value',
        'reason',
        'active',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'expires_at' => 'datetime',
        ];
    }

    public const TYPE_IP = 'ip';
    public const TYPE_EMAIL_DOMAIN = 'email_domain';
    public const TYPE_WORD = 'word';
    public const TYPE_USER_AGENT = 'user_agent';

    public function scopeActive($query)
    {
        return $query->where('active', true)
            ->where(function ($q) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public static function isBlacklisted(string $type, string $value): bool
    {
        $cacheKey = "blacklist.{$type}";
        
        $blacklist = Cache::remember($cacheKey, 300, function () use ($type) {
            return self::active()
                ->ofType($type)
                ->pluck('value')
                ->toArray();
        });

        if ($type === self::TYPE_IP) {
            return self::matchIp($value, $blacklist);
        }

        if ($type === self::TYPE_WORD) {
            return self::containsWord($value, $blacklist);
        }

        return in_array(strtolower($value), array_map('strtolower', $blacklist));
    }

    public static function matchIp(string $ip, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (str_contains($pattern, '/')) {
                if (self::ipInRange($ip, $pattern)) {
                    return true;
                }
            } elseif (str_contains($pattern, '*')) {
                $regex = '/^' . str_replace(['*', '.'], ['.*', '\\.'], $pattern) . '$/';
                if (preg_match($regex, $ip)) {
                    return true;
                }
            } elseif ($ip === $pattern) {
                return true;
            }
        }
        return false;
    }

    public static function ipInRange(string $ip, string $cidr): bool
    {
        [$subnet, $bits] = explode('/', $cidr);
        $ip = ip2long($ip);
        $subnet = ip2long($subnet);
        $mask = -1 << (32 - (int) $bits);
        $subnet &= $mask;
        return ($ip & $mask) === $subnet;
    }

    public static function containsWord(string $text, array $words): bool
    {
        $text = strtolower($text);
        foreach ($words as $word) {
            if (str_contains($text, strtolower($word))) {
                return true;
            }
        }
        return false;
    }

    public static function clearCache(): void
    {
        Cache::forget('blacklist.' . self::TYPE_IP);
        Cache::forget('blacklist.' . self::TYPE_EMAIL_DOMAIN);
        Cache::forget('blacklist.' . self::TYPE_WORD);
        Cache::forget('blacklist.' . self::TYPE_USER_AGENT);
    }

    protected static function boot()
    {
        parent::boot();

        static::saved(function ($blacklist) {
            Cache::forget("blacklist.{$blacklist->type}");
        });

        static::deleted(function ($blacklist) {
            Cache::forget("blacklist.{$blacklist->type}");
        });
    }
}
