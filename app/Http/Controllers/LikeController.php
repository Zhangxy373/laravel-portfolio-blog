<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\Like;
use Illuminate\Http\Request;

class LikeController extends Controller
{
    public function toggle(Request $request, string $locale, Content $content)
    {
        $user = auth()->user();
        
        $existing = Like::where('content_id', $content->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            $existing->delete();
            $liked = false;
        } else {
            Like::create([
                'content_id' => $content->id,
                'user_id' => $user->id,
            ]);
            $liked = true;
        }

        if ($request->expectsJson()) {
            $likesCount = $content->fresh()->likes_count;

            return response()->json([
                'liked' => $liked,
                'count' => $likesCount,
                'likes_count' => $likesCount,
            ]);
        }

        return back();
    }
}
