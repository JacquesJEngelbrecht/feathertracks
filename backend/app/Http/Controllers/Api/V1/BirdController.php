<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\ActivityEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Birds\StoreBirdRequest;
use App\Http\Requests\Birds\UpdateBirdRequest;
use App\Http\Resources\BirdResource;
use App\Models\Activity;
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

        Activity::log($user, $bird, ActivityEvent::BirdCreated, [
            'identifier' => $bird->identifier,
            'species_id' => $bird->species_id,
        ]);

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

    public function pedigree(Request $request, Bird $bird): JsonResponse
    {
        Gate::authorize('view', $bird);

        $generations = (int) $request->query('generations', '4');
        $generations = max(1, min(5, $generations));

        return response()->json([
            'data' => $this->buildPedigreeNode($bird, $generations),
            'meta' => ['generations' => $generations],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildPedigreeNode(Bird $bird, int $depth): array
    {
        $node = [
            'id' => $bird->id,
            'identifier' => $bird->identifier,
            'sex' => $bird->sex->value,
            'species_id' => $bird->species_id,
            'mutation_id' => $bird->mutation_id,
            'father' => null,
            'mother' => null,
        ];

        if ($depth <= 0) {
            return $node;
        }

        if ($bird->father_id !== null && ($father = Bird::query()->find($bird->father_id)) !== null) {
            $node['father'] = $this->buildPedigreeNode($father, $depth - 1);
        }
        if ($bird->mother_id !== null && ($mother = Bird::query()->find($bird->mother_id)) !== null) {
            $node['mother'] = $this->buildPedigreeNode($mother, $depth - 1);
        }

        return $node;
    }
}
