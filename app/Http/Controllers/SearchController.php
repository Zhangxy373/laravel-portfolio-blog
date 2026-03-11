<?php

namespace App\Http\Controllers;

use App\Models\Content;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function index(Request $request, string $locale)
    {
        $query = $request->input('q', '');
        $type = $request->input('type');
        
        if (strlen($query) < 2) {
            return view('pages.search', [
                'locale' => $locale,
                'query' => $query,
                'results' => collect(),
                'type' => $type,
            ]);
        }

        $contentQuery = Content::with(['translations', 'author'])
            ->published()
            ->public()
            ->where(function ($queryBuilder) use ($query, $locale) {
                $queryBuilder->whereHas('translations', function ($q) use ($query, $locale) {
                    $q->where('locale', $locale)->where(function ($q2) use ($query) {
                        $q2->where('title', 'like', "%{$query}%")
                            ->orWhere('excerpt', 'like', "%{$query}%")
                            ->orWhere('body', 'like', "%{$query}%");
                    });
                })->orWhere(function ($fallbackBuilder) use ($query, $locale) {
                    $fallbackBuilder
                        ->whereDoesntHave('translations', function ($q) use ($locale) {
                            $q->where('locale', $locale);
                        })
                        ->whereHas('translations', function ($q) use ($query) {
                            $q->where('locale', config('app.default_locale', 'zh-hans'))
                                ->where(function ($q2) use ($query) {
                                    $q2->where('title', 'like', "%{$query}%")
                                        ->orWhere('excerpt', 'like', "%{$query}%")
                                        ->orWhere('body', 'like', "%{$query}%");
                                });
                        });
                });
            });

        if ($type && in_array($type, ['post', 'portfolio'])) {
            $contentQuery->ofType($type);
        }

        $results = $contentQuery->latest()
            ->paginate(20)
            ->withQueryString();

        return view('pages.search', compact('locale', 'query', 'results', 'type'));
    }
}
