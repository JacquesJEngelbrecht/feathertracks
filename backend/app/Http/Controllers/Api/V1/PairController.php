<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\ActivityEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pairs\StorePairRequest;
use App\Http\Requests\Pairs\UpdatePairRequest;
use App\Http\Resources\PairResource;
use App\Models\Activity;
use App\Models\Pair;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Gate;

class PairController extends Controller implements HasMiddleware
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

    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        $pairs = Pair::query()
            ->ownedBy($user)
            ->orderByDesc('created_at')
            ->get();

        return PairResource::collection($pairs);
    }

    public function store(StorePairRequest $request): PairResource
    {
        /** @var User $user */
        $user = $request->user();

        /** @var array<string, mixed> $data */
        $data = $request->validated();
        $data['user_id'] = $user->id;

        $pair = Pair::query()->create($data);

        Activity::log($user, $pair, ActivityEvent::PairCreated, [
            'name' => $pair->name,
            'male_bird_id' => $pair->male_bird_id,
            'female_bird_id' => $pair->female_bird_id,
        ]);

        return new PairResource($pair);
    }

    public function show(Request $request, Pair $pair): PairResource
    {
        Gate::authorize('view', $pair);

        return new PairResource($pair);
    }

    public function update(UpdatePairRequest $request, Pair $pair): PairResource
    {
        Gate::authorize('update', $pair);

        $pair->update($request->validated());

        return new PairResource($pair->refresh());
    }

    public function destroy(Request $request, Pair $pair): JsonResponse
    {
        Gate::authorize('delete', $pair);

        $pair->delete();

        return response()->json(status: 204);
    }
}
