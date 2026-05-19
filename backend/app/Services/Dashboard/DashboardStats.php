<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Enums\BirdStatus;
use App\Enums\ClutchStatus;
use App\Enums\PairStatus;
use App\Enums\TransferStatus;
use App\Models\Bird;
use App\Models\Clutch;
use App\Models\HealthEvent;
use App\Models\Pair;
use App\Models\Transfer;
use App\Models\User;

class DashboardStats
{
    public function __construct(private readonly User $user) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'birds' => $this->birdStats(),
            'pairs' => $this->pairStats(),
            'clutches' => $this->clutchStats(),
            'transfers' => $this->transferStats(),
            'recent' => [
                'health_events' => $this->recentHealthEvents(),
                'transfers' => $this->recentTransfers(),
            ],
        ];
    }

    /**
     * @return array<string, int>
     */
    private function birdStats(): array
    {
        $byStatus = Bird::query()
            ->where('user_id', $this->user->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $counts = [];
        foreach (BirdStatus::cases() as $status) {
            $counts[$status->value] = (int) ($byStatus[$status->value] ?? 0);
        }
        $counts['total'] = array_sum($counts);

        return $counts;
    }

    /**
     * @return array<string, int>
     */
    private function pairStats(): array
    {
        $byStatus = Pair::query()
            ->where('user_id', $this->user->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $counts = [];
        foreach (PairStatus::cases() as $status) {
            $counts[$status->value] = (int) ($byStatus[$status->value] ?? 0);
        }
        $counts['total'] = array_sum($counts);

        return $counts;
    }

    /**
     * @return array<string, mixed>
     */
    private function clutchStats(): array
    {
        $pairIds = Pair::query()->where('user_id', $this->user->id)->pluck('id');

        $base = Clutch::query()->whereIn('pair_id', $pairIds);

        $byStatus = (clone $base)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $statuses = [];
        foreach (ClutchStatus::cases() as $status) {
            $statuses[$status->value] = (int) ($byStatus[$status->value] ?? 0);
        }

        $totals = (clone $base)
            ->selectRaw('COALESCE(SUM(egg_count), 0) as eggs, COALESCE(SUM(hatched_count), 0) as hatched')
            ->first();

        $eggs = (int) ($totals->eggs ?? 0);
        $hatched = (int) ($totals->hatched ?? 0);

        return [
            'by_status' => $statuses,
            'total' => array_sum($statuses),
            'eggs_laid' => $eggs,
            'eggs_hatched' => $hatched,
            'hatch_rate' => $eggs > 0 ? round(($hatched / $eggs) * 100, 1) : 0.0,
        ];
    }

    /**
     * @return array<string, int>
     */
    private function transferStats(): array
    {
        return [
            'pending_incoming' => Transfer::query()
                ->where('to_user_id', $this->user->id)
                ->where('status', TransferStatus::Pending)
                ->count(),
            'pending_outgoing' => Transfer::query()
                ->where('from_user_id', $this->user->id)
                ->where('status', TransferStatus::Pending)
                ->count(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function recentHealthEvents(): array
    {
        return HealthEvent::query()
            ->whereIn('bird_id', Bird::query()->where('user_id', $this->user->id)->select('id'))
            ->latest('occurred_on')
            ->limit(5)
            ->get(['id', 'bird_id', 'type', 'occurred_on', 'title'])
            ->map(fn (HealthEvent $e) => [
                'id' => $e->id,
                'bird_id' => $e->bird_id,
                'type' => $e->type->value,
                'occurred_on' => $e->occurred_on->toDateString(),
                'title' => $e->title,
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function recentTransfers(): array
    {
        return Transfer::query()
            ->where(fn ($q) => $q->where('from_user_id', $this->user->id)->orWhere('to_user_id', $this->user->id))
            ->latest('created_at')
            ->limit(5)
            ->get(['id', 'bird_id', 'from_user_id', 'to_user_id', 'type', 'status', 'occurred_on'])
            ->map(fn (Transfer $t) => [
                'id' => $t->id,
                'bird_id' => $t->bird_id,
                'from_user_id' => $t->from_user_id,
                'to_user_id' => $t->to_user_id,
                'type' => $t->type->value,
                'status' => $t->status->value,
                'occurred_on' => $t->occurred_on->toDateString(),
            ])
            ->all();
    }
}
