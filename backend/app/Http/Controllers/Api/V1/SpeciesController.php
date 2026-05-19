<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MutationResource;
use App\Http\Resources\SpeciesResource;
use App\Models\Species;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SpeciesController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return SpeciesResource::collection(
            Species::query()->orderBy('common_name')->get()
        );
    }

    public function show(Species $species): SpeciesResource
    {
        return new SpeciesResource($species->load('mutations'));
    }

    public function mutations(Species $species): AnonymousResourceCollection
    {
        return MutationResource::collection(
            $species->mutations()->orderBy('name')->get()
        );
    }
}
