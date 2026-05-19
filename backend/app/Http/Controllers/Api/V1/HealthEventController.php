<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\ActivityEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\HealthEvents\StoreHealthEventRequest;
use App\Http\Requests\HealthEvents\UpdateHealthEventRequest;
use App\Http\Resources\HealthEventResource;
use App\Models\Activity;
use App\Models\Bird;
use App\Models\HealthEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Gate;

class HealthEventController extends Controller implements HasMiddleware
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

    public function index(Request $request, Bird $bird): AnonymousResourceCollection
    {
        Gate::authorize('view', $bird);

        return HealthEventResource::collection(
            $bird->healthEvents()->orderByDesc('occurred_on')->get()
        );
    }

    public function store(StoreHealthEventRequest $request, Bird $bird): HealthEventResource
    {
        Gate::authorize('update', $bird);

        /** @var array<string, mixed> $data */
        $data = $request->validated();

        /** @var HealthEvent $event */
        $event = $bird->healthEvents()->create($data);

        Activity::log($bird->owner, $event, ActivityEvent::HealthEventRecorded, [
            'bird_id' => $bird->id,
            'type' => $event->type->value,
            'occurred_on' => $event->occurred_on->toDateString(),
            'title' => $event->title,
        ]);

        return new HealthEventResource($event);
    }

    public function show(Request $request, HealthEvent $healthEvent): HealthEventResource
    {
        Gate::authorize('view', $healthEvent);

        return new HealthEventResource($healthEvent);
    }

    public function update(UpdateHealthEventRequest $request, HealthEvent $healthEvent): HealthEventResource
    {
        Gate::authorize('update', $healthEvent);

        $healthEvent->update($request->validated());

        return new HealthEventResource($healthEvent->refresh());
    }

    public function destroy(Request $request, HealthEvent $healthEvent): JsonResponse
    {
        Gate::authorize('delete', $healthEvent);

        $healthEvent->delete();

        return response()->json(status: 204);
    }
}
