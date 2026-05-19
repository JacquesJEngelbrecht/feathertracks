<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use App\Models\Bird;
use App\Models\Clutch;
use App\Models\HealthEvent;
use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class MediaController extends Controller implements HasMiddleware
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

    public function indexForBird(Request $request, Bird $bird): AnonymousResourceCollection
    {
        Gate::authorize('view', $bird);

        return MediaResource::collection($bird->media()->get());
    }

    public function storeForBird(Request $request, Bird $bird): JsonResponse
    {
        Gate::authorize('update', $bird);

        return $this->store($request, $bird);
    }

    public function indexForClutch(Request $request, Clutch $clutch): AnonymousResourceCollection
    {
        Gate::authorize('view', $clutch);

        return MediaResource::collection($clutch->media()->get());
    }

    public function storeForClutch(Request $request, Clutch $clutch): JsonResponse
    {
        Gate::authorize('update', $clutch);

        return $this->store($request, $clutch);
    }

    public function indexForHealthEvent(Request $request, HealthEvent $healthEvent): AnonymousResourceCollection
    {
        Gate::authorize('view', $healthEvent);

        return MediaResource::collection($healthEvent->media()->get());
    }

    public function storeForHealthEvent(Request $request, HealthEvent $healthEvent): JsonResponse
    {
        Gate::authorize('update', $healthEvent);

        return $this->store($request, $healthEvent);
    }

    public function destroy(Request $request, Media $media): JsonResponse
    {
        Gate::authorize('delete', $media);

        $media->deleteFile();
        $media->delete();

        return response()->json(null, 204);
    }

    public function setPrimary(Request $request, Media $media): MediaResource
    {
        Gate::authorize('update', $media);

        DB::transaction(function () use ($media): void {
            Media::query()
                ->where('model_type', $media->model_type)
                ->where('model_id', $media->model_id)
                ->where('id', '!=', $media->id)
                ->update(['is_primary' => false]);

            $media->is_primary = true;
            $media->save();
        });

        return new MediaResource($media->refresh());
    }

    private function store(Request $request, Model $parent): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $maxKb = (int) config('media.max_size_kb', 10240);
        $allowedExts = implode(',', (array) config('media.allowed_extensions', ['jpg', 'jpeg', 'png', 'webp']));
        $allowedMimes = (array) config('media.allowed_mime_types', ['image/jpeg', 'image/png', 'image/webp']);

        $validated = $request->validate([
            'file' => ['required', 'file', "mimes:{$allowedExts}", "max:{$maxKb}"],
            'is_primary' => ['sometimes', 'boolean'],
        ]);

        /** @var UploadedFile $file */
        $file = $validated['file'];

        if (! in_array($file->getMimeType(), $allowedMimes, true)) {
            return response()->json([
                'message' => 'The file must be a JPEG, PNG, or WebP image.',
                'errors' => ['file' => ['The file must be a JPEG, PNG, or WebP image.']],
            ], 422);
        }

        $max = (int) config('media.max_per_parent', 20);
        $count = $parent->morphMany(Media::class, 'model')->count();
        if ($count >= $max) {
            return response()->json([
                'message' => "Maximum of {$max} media items per item reached.",
                'errors' => ['file' => ["Maximum of {$max} media items reached."]],
            ], 422);
        }

        $disk = (string) config('media.disk', 'r2');
        $folder = strtolower(class_basename($parent::class)).'/'.$parent->getKey();
        $path = $file->store($folder, ['disk' => $disk]);

        $shouldBePrimary = (bool) ($validated['is_primary'] ?? false) || $count === 0;
        if ($shouldBePrimary) {
            $parent->morphMany(Media::class, 'model')->update(['is_primary' => false]);
        }

        $media = Media::query()->create([
            'model_type' => $parent::class,
            'model_id' => $parent->getKey(),
            'disk' => $disk,
            'path' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => (string) $file->getMimeType(),
            'size_bytes' => $file->getSize(),
            'is_primary' => $shouldBePrimary,
            'position' => $count,
            'uploaded_by_user_id' => $user->id,
        ]);

        return (new MediaResource($media))->response()->setStatusCode(201);
    }
}
