<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\ActivityEvent;
use App\Enums\ClutchStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Clutches\StoreClutchRequest;
use App\Http\Requests\Clutches\UpdateClutchRequest;
use App\Http\Resources\ClutchResource;
use App\Models\Activity;
use App\Models\Clutch;
use App\Models\Pair;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Gate;

class ClutchController extends Controller implements HasMiddleware
{
    /**
     * @return array<int, Middleware|string>
     */
    public static function middleware(): array
    {
        return [
            'auth:sanctum',
        ];
    }

    public function index(Request $request, Pair $pair): AnonymousResourceCollection
    {
        Gate::authorize('view', $pair);

        return ClutchResource::collection(
            $pair->clutches()->orderByDesc('laid_on')->get()
        );
    }

    public function store(StoreClutchRequest $request, Pair $pair): ClutchResource
    {
        Gate::authorize('update', $pair);

        /** @var array<string, mixed> $data */
        $data = $request->validated();

        /** @var Clutch $clutch */
        $clutch = $pair->clutches()->create($data);

        Activity::log($pair->owner, $clutch, ActivityEvent::ClutchRecorded, [
            'pair_id' => $clutch->pair_id,
            'laid_on' => $clutch->laid_on->toDateString(),
            'egg_count' => $clutch->egg_count,
        ]);

        return new ClutchResource($clutch);
    }

    public function show(Request $request, Clutch $clutch): ClutchResource
    {
        Gate::authorize('view', $clutch);

        return new ClutchResource($clutch);
    }

    public function update(UpdateClutchRequest $request, Clutch $clutch): ClutchResource
    {
        Gate::authorize('update', $clutch);

        $previousStatus = $clutch->status;
        $clutch->update($request->validated());
        $clutch->refresh();

        if ($previousStatus !== ClutchStatus::Hatched && $clutch->status === ClutchStatus::Hatched) {
            Activity::log($clutch->pair->owner, $clutch, ActivityEvent::ClutchHatched, [
                'pair_id' => $clutch->pair_id,
                'hatched_count' => $clutch->hatched_count,
                'egg_count' => $clutch->egg_count,
            ]);
        }

        return new ClutchResource($clutch);
    }

    public function destroy(Request $request, Clutch $clutch): JsonResponse
    {
        Gate::authorize('delete', $clutch);

        $clutch->delete();

        return response()->json(status: 204);
    }
}
