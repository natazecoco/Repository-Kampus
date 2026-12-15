<?php

namespace App\Filament\Widgets;

use App\Models\Publication;
use App\Models\Topic;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    // Mengatur urutan agar tampil paling atas di dashboard
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        return [
            Stat::make('Publikasi', Publication::count())
                ->description('Jumlah karya ilmiah di repositori')
                ->descriptionIcon('heroicon-m-document-text')
                ->color('success'),

            Stat::make('Mahasiswa terdaftar', User::where('role', 'student')->count())
                ->description('Jumlah akun mahasiswa')
                ->descriptionIcon('heroicon-m-users')
                ->color('info'),

            Stat::make('Topik aktif', Topic::where('is_active', true)->count())
                ->description('Topik yang dapat dipilih')
                ->descriptionIcon('heroicon-m-tag')
                ->color('primary'),
        ];
    }
}
