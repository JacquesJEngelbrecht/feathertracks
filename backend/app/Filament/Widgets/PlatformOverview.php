<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\BirdStatus;
use App\Enums\PairStatus;
use App\Enums\TransferStatus;
use App\Models\Bird;
use App\Models\Pair;
use App\Models\Transfer;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PlatformOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        return [
            Stat::make('Users', User::query()->count())
                ->description('Total registered accounts')
                ->color('primary'),
            Stat::make('Birds', Bird::query()->count())
                ->description(Bird::query()->where('status', BirdStatus::Alive)->count().' alive')
                ->color('success'),
            Stat::make('Active pairs', Pair::query()->where('status', PairStatus::Active)->count())
                ->description(Pair::query()->count().' total')
                ->color('info'),
            Stat::make('Pending transfers', Transfer::query()->where('status', TransferStatus::Pending)->count())
                ->description('Awaiting completion')
                ->color('warning'),
        ];
    }
}
