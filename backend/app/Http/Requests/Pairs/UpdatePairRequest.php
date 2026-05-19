<?php

declare(strict_types=1);

namespace App\Http\Requests\Pairs;

use App\Enums\BirdSex;
use App\Enums\PairStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePairRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $userId = $this->user()?->id;

        return [
            'name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'male_bird_id' => [
                'sometimes',
                'required',
                'uuid',
                Rule::exists('birds', 'id')->where(
                    fn ($q) => $q->where('user_id', $userId)
                        ->where('sex', BirdSex::Male->value)
                        ->whereNull('deleted_at')
                ),
            ],
            'female_bird_id' => [
                'sometimes',
                'required',
                'uuid',
                'different:male_bird_id',
                Rule::exists('birds', 'id')->where(
                    fn ($q) => $q->where('user_id', $userId)
                        ->where('sex', BirdSex::Female->value)
                        ->whereNull('deleted_at')
                ),
            ],
            'status' => ['sometimes', 'required', Rule::enum(PairStatus::class)],
            'started_on' => ['sometimes', 'nullable', 'date', 'before_or_equal:today'],
            'ended_on' => ['sometimes', 'nullable', 'date', 'after_or_equal:started_on'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }
}
