<?php

namespace App\Filament\Widgets;

use App\Models\Publication;
use App\Models\Topic;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminInsightWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $mostViewed = Publication::orderByDesc('views_count')->first();
        $mostDownloaded = Publication::withCount('files')->orderByDesc('files_count')->first();
        $activeTopics = Topic::where('is_active', true)->count();
        $studentUsers = User::where('role', 'student')->count();
        $publications = Publication::count();
        $methods = Publication::whereNotNull('research_method')->where('research_method', '!=', '')->distinct()->count('research_method');
        $bookmarkCount = DB::table('bookmarks')->count();
        $totalViews = Publication::sum('views_count');
        $totalDownloads = DB::table('publication_files')->sum('downloads_count');
        $mostViewedTitle = Str::limit($mostViewed?->title ?? 'Belum ada', 45);

        return [
            Stat::make('Publikasi', $publications)
                ->description('Jumlah publikasi dalam repositori')
                ->color('success'),
            Stat::make('Mahasiswa', $studentUsers)
                ->description('Jumlah akun mahasiswa')
                ->color('info'),
            Stat::make('Topik aktif', $activeTopics)
                ->description('Topik yang dapat dipilih')
                ->color('primary'),
            Stat::make('Metode penelitian', $methods)
                ->description('Metode yang tercatat pada publikasi')
                ->color('warning'),
            Stat::make('Publikasi tersimpan', $bookmarkCount)
                ->description('Jumlah publikasi yang disimpan pengguna')
                ->color('danger'),
            Stat::make('Tayangan', number_format($totalViews))
                ->description('Jumlah tayangan publikasi')
                ->color('secondary'),
            Stat::make('Unduhan', number_format($totalDownloads))
                ->description('Jumlah berkas yang diunduh')
                ->color('gray'),
            Stat::make('Paling banyak dilihat', $mostViewedTitle)
                ->description('Publikasi dengan tayangan terbanyak')
                ->color('success'),
        ];
    }
}
