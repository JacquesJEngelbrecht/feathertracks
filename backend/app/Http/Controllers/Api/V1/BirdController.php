<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Birds\StoreBirdRequest;
use App\Http\Requests\Birds\UpdateBirdRequest;
use App\Http\Resources\BirdResource;
use App\Models\Bird;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Gate;

class BirdController extends Controller implements HasMiddleware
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

        $birds = Bird::query()
            ->ownedBy($user)
            ->orderByDesc('created_at')
            ->get();

        return BirdResource::collection($birds);
    }

    public function store(StoreBirdRequest $request): BirdResource
    {
        /** @var User $user */
        $user = $request->user();

        /** @var array<string, mixed> $data */
        $data = $request->validated();
        $data['user_id'] = $user->id;

        $bird = Bird::query()->create($data);

        return new BirdResource($bird);
    }

    public function show(Request $request, Bird $bird): BirdResource
    {
        Gate::authorize('view', $bird);

        return new BirdResource($bird);
    }

    public function update(UpdateBirdRequest $request, Bird $bird): BirdResource
    {
        Gate::authorize('update', $bird);

        $bird->update($request->validated());

        return new BirdResource($bird->refresh());
    }

    public function destroy(Request $request, Bird $bird): JsonResponse
    {
        Gate::authorize('delete', $bird);

        $bird->delete();

        return response()->json(status: 204);
    }
}
