<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\ActivityEvent;
use App\Enums\BirdStatus;
use App\Enums\TransferStatus;
use App\Enums\TransferType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Transfers\StoreTransferRequest;
use App\Http\Resources\TransferResource;
use App\Models\Activity;
use App\Models\Bird;
use App\Models\Transfer;
use App\Models\User;
use App\Notifications\Transfers\TransferCancelled;
use App\Notifications\Transfers\TransferCompleted;
use App\Notifications\Transfers\TransferRequested;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class TransferController extends Controller implements HasMiddleware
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

        $transfers = Transfer::query()
            ->where(fn ($q) => $q->where('from_user_id', $user->id)->orWhere('to_user_id', $user->id))
            ->orderByDesc('created_at')
            ->get();

        return TransferResource::collection($transfers);
    }

    public function indexForBird(Request $request, Bird $bird): AnonymousResourceCollection
    {
        Gate::authorize('view', $bird);

        return TransferResource::collection(
            Transfer::query()->where('bird_id', $bird->id)->orderByDesc('created_at')->get()
        );
    }

    public function store(StoreTransferRequest $request, Bird $bird): TransferResource
    {
        Gate::authorize('update', $bird);

        /** @var User $user */
        $user = $request->user();

        /** @var array<string, mixed> $data */
        $data = $request->validated();
        $data['bird_id'] = $bird->id;
        $data['from_user_id'] = $user->id;
        $data['status'] = TransferStatus::Pending->value;

        $transfer = Transfer::query()->create($data);

        Activity::log($user, $transfer, ActivityEvent::TransferInitiated, [
            'bird_id' => $bird->id,
            'type' => $transfer->type->value,
            'to_user_id' => $transfer->to_user_id,
        ], audience: array_filter([$transfer->to_user_id]));

        if ($transfer->to_user_id !== null) {
            $recipient = User::query()->find($transfer->to_user_id);
            $recipient?->notify(new TransferRequested($transfer));
        }

        return new TransferResource($transfer);
    }

    public function show(Request $request, Transfer $transfer): TransferResource
    {
        Gate::authorize('view', $transfer);

        return new TransferResource($transfer);
    }

    public function complete(Request $request, Transfer $transfer): TransferResource
    {
        Gate::authorize('complete', $transfer);

        /** @var User $actor */
        $actor = $request->user();

        DB::transaction(function () use ($transfer): void {
            $bird = $transfer->bird()->lockForUpdate()->firstOrFail();

            if ($transfer->type->requiresRecipient() && $transfer->to_user_id !== null) {
                $bird->user_id = $transfer->to_user_id;
                $bird->status = BirdStatus::Alive;
            } elseif ($transfer->type === TransferType::Loss) {
                $bird->status = BirdStatus::Lost;
            } elseif ($transfer->type === TransferType::Death) {
                $bird->status = BirdStatus::Deceased;
            }
            $bird->save();

            $transfer->status = TransferStatus::Completed;
            $transfer->completed_at = now();
            $transfer->save();
        });

        Activity::log($actor, $transfer, ActivityEvent::TransferCompleted, [
            'bird_id' => $transfer->bird_id,
            'type' => $transfer->type->value,
            'from_user_id' => $transfer->from_user_id,
            'to_user_id' => $transfer->to_user_id,
        ], audience: array_filter([$transfer->from_user_id, $transfer->to_user_id]));

        $this->notifyParticipants($transfer, new TransferCompleted($transfer));

        return new TransferResource($transfer->refresh());
    }

    public function cancel(Request $request, Transfer $transfer): TransferResource
    {
        Gate::authorize('cancel', $transfer);

        /** @var User $actor */
        $actor = $request->user();

        $transfer->status = TransferStatus::Cancelled;
        $transfer->cancelled_at = now();
        $transfer->save();

        Activity::log($actor, $transfer, ActivityEvent::TransferCancelled, [
            'bird_id' => $transfer->bird_id,
            'type' => $transfer->type->value,
            'from_user_id' => $transfer->from_user_id,
            'to_user_id' => $transfer->to_user_id,
        ], audience: array_filter([$transfer->from_user_id, $transfer->to_user_id]));

        $this->notifyParticipants($transfer, new TransferCancelled($transfer));

        return new TransferResource($transfer->refresh());
    }

    private function notifyParticipants(Transfer $transfer, mixed $notification): void
    {
        $ids = array_filter([$transfer->from_user_id, $transfer->to_user_id]);
        if ($ids === []) {
            return;
        }

        User::query()->whereIn('id', $ids)->get()->each->notify($notification);
    }
}
