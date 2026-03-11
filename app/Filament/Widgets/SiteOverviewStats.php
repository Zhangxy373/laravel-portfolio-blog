<?php

namespace App\Filament\Widgets;

use App\Models\Comment;
use App\Models\Content;
use App\Models\MediaAsset;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;

class SiteOverviewStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $stats = Cache::remember('admin.dashboard.site-overview', 300, function (): array {
            return [
                'contents' => Content::count(),
                'posts' => Content::where('type', 'post')->count(),
                'portfolios' => Content::where('type', 'portfolio')->count(),
                'users' => User::count(),
                'pending_comments' => Comment::where('status', 'pending')->count(),
                'approved_comments' => Comment::where('status', 'approved')->count(),
                'media' => MediaAsset::count(),
                'views' => Content::sum('views_count'),
                'likes' => Content::sum('likes_count'),
            ];
        });

        return [
            Stat::make('Total Content', number_format($stats['contents']))
                ->description('Posts: ' . number_format($stats['posts']) . ' | Portfolio: ' . number_format($stats['portfolios']))
                ->descriptionIcon('heroicon-m-document-text')
                ->color('primary'),
            Stat::make('Users', number_format($stats['users']))
                ->description('Registered admin/users')
                ->descriptionIcon('heroicon-m-users')
                ->color('success'),
            Stat::make('Comments', number_format($stats['approved_comments']))
                ->description('Pending review: ' . number_format($stats['pending_comments']))
                ->descriptionIcon('heroicon-m-chat-bubble-left-right')
                ->color($stats['pending_comments'] > 0 ? 'warning' : 'success'),
            Stat::make('Media Assets', number_format($stats['media']))
                ->description('Total uploaded files')
                ->descriptionIcon('heroicon-m-photo')
                ->color('info'),
            Stat::make('Total Views', number_format($stats['views']))
                ->description('Likes: ' . number_format($stats['likes']))
                ->descriptionIcon('heroicon-m-eye')
                ->color('gray'),
        ];
    }
}
