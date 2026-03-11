<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Comment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'content_id',
        'user_id',
        'parent_id',
        'body',
        'status',
        'page_locale',
        'ip_address',
        'user_agent',
    ];

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Comment::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_id');
    }

    public function approvedReplies(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_id')->where('status', 'approved');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeRejected($query)
    {
        return $query->where('status', 'rejected');
    }

    public function scopeSpam($query)
    {
        return $query->where('status', 'spam');
    }

    public function scopeRoots($query)
    {
        return $query->whereNull('parent_id');
    }

    public function approve(): void
    {
        $this->update(['status' => 'approved']);
        $this->content->increment('comments_count');
    }

    public function reject(): void
    {
        $wasApproved = $this->status === 'approved';
        $this->update(['status' => 'rejected']);
        
        if ($wasApproved) {
            $this->content->decrement('comments_count');
        }
    }

    public function markAsSpam(): void
    {
        $wasApproved = $this->status === 'approved';
        $this->update(['status' => 'spam']);
        
        if ($wasApproved) {
            $this->content->decrement('comments_count');
        }
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isTopLevel(): bool
    {
        return $this->parent_id === null;
    }

    public function getDepth(): int
    {
        $depth = 0;
        $parent = $this->parent;
        
        while ($parent) {
            $depth++;
            $parent = $parent->parent;
        }
        
        return $depth;
    }
}
