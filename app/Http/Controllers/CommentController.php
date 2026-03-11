<?php

namespace App\Http\Controllers;

use App\Models\Blacklist;
use App\Models\Comment;
use App\Models\Content;
use App\Models\ModerationRule;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class CommentController extends Controller
{
    public function store(Request $request, string $locale)
    {
        $request->validate([
            'content_id' => 'required|exists:contents,id',
            'parent_id' => 'nullable|exists:comments,id',
            'body' => 'required|string|max:2000|min:2',
        ]);

        $content = Content::findOrFail($request->content_id);
        
        if ($content->visibility === 'private') {
            abort(403);
        }

        $user = auth()->user();
        
        if (Blacklist::isBlacklisted('ip', $request->ip())) {
            return back()->with('error', __('Your IP has been blocked.'));
        }

        $emailDomain = explode('@', $user->email)[1] ?? '';
        if (Blacklist::isBlacklisted('email_domain', $emailDomain)) {
            return back()->with('error', __('Your email domain has been blocked.'));
        }

        if (Blacklist::isBlacklisted('word', $request->body)) {
            return back()->with('error', __('Your comment contains blocked words.'));
        }

        if ($request->parent_id) {
            $parent = Comment::find($request->parent_id);
            if (!$parent || $parent->content_id !== $content->id) {
                abort(400);
            }
            if ($parent->getDepth() >= 1) {
                $request->merge(['parent_id' => $parent->parent_id ?? $parent->id]);
            }
        }

        $comment = Comment::create([
            'content_id' => $content->id,
            'user_id' => $user->id,
            'parent_id' => $request->parent_id,
            'body' => strip_tags($request->body),
            'page_locale' => $locale,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'status' => 'pending',
        ]);

        $status = $this->determineCommentStatus($comment);
        $comment->update(['status' => $status]);
        
        if ($status === 'approved') {
            $content->increment('comments_count');
        }

        $message = $status === 'approved' 
            ? __('Comment posted successfully.')
            : __('Comment submitted for review.');

        return back()->with('success', $message);
    }

    public function destroy(Request $request, string $locale, Comment $comment)
    {
        $user = auth()->user();
        
        if ($comment->user_id !== $user->id && !$user->isEditor()) {
            abort(403);
        }

        if ($comment->status === 'approved') {
            $comment->content->decrement('comments_count');
        }

        $comment->delete();

        return back()->with('success', __('Comment deleted.'));
    }

    protected function determineCommentStatus(Comment $comment): string
    {
        $moderationMode = Setting::get('comment_moderation', 'manual');

        if ($moderationMode === 'auto') {
            return $this->normalizeModerationAction(
                ModerationRule::evaluateComment($comment)
            );
        }

        if ($moderationMode === 'verified' && $comment->user->email_verified_at) {
            $approvedCount = $comment->user->comments()->approved()->count();
            if ($approvedCount >= 3) {
                return $this->normalizeModerationAction(
                    ModerationRule::evaluateComment($comment)
                );
            }
        }

        return 'pending';
    }

    protected function normalizeModerationAction(string $action): string
    {
        return match ($action) {
            ModerationRule::ACTION_APPROVE => 'approved',
            ModerationRule::ACTION_REJECT => 'rejected',
            ModerationRule::ACTION_SPAM => 'spam',
            default => 'pending',
        };
    }
}
