<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ModerationRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'rule_type',
        'conditions',
        'action',
        'priority',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'conditions' => 'array',
            'active' => 'boolean',
        ];
    }

    public const TYPE_COMMENT = 'comment';
    public const TYPE_USER = 'user';

    public const ACTION_APPROVE = 'approve';
    public const ACTION_PENDING = 'pending';
    public const ACTION_REJECT = 'reject';
    public const ACTION_SPAM = 'spam';

    public function scopeActive($query)
    {
        return $query->where('active', true);
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('rule_type', $type);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('priority', 'desc');
    }

    public static function evaluateComment(Comment $comment): string
    {
        $rules = self::active()
            ->ofType(self::TYPE_COMMENT)
            ->ordered()
            ->get();

        foreach ($rules as $rule) {
            if ($rule->matchesComment($comment)) {
                return $rule->action;
            }
        }

        return self::ACTION_PENDING;
    }

    public function matchesComment(Comment $comment): bool
    {
        $conditions = $this->conditions;

        foreach ($conditions as $condition) {
            $field = $condition['field'] ?? null;
            $operator = $condition['operator'] ?? 'equals';
            $value = $condition['value'] ?? null;

            if (!$this->evaluateCondition($comment, $field, $operator, $value)) {
                return false;
            }
        }

        return true;
    }

    protected function evaluateCondition($comment, string $field, string $operator, $value): bool
    {
        $fieldValue = match ($field) {
            'body_length' => strlen($comment->body),
            'link_count' => preg_match_all('/https?:\/\//', $comment->body),
            'user_comment_count' => $comment->user->comments()->approved()->count(),
            'user_is_verified' => $comment->user->email_verified_at !== null,
            'body' => $comment->body,
            default => null,
        };

        if ($fieldValue === null) {
            return true;
        }

        return match ($operator) {
            'equals' => $fieldValue == $value,
            'not_equals' => $fieldValue != $value,
            'greater_than' => $fieldValue > $value,
            'less_than' => $fieldValue < $value,
            'contains' => str_contains(strtolower($fieldValue), strtolower($value)),
            'not_contains' => !str_contains(strtolower($fieldValue), strtolower($value)),
            'matches' => preg_match($value, $fieldValue),
            default => true,
        };
    }
}
