<?php

declare(strict_types=1);

namespace App\Http\Requests\Birds;

use App\Enums\BirdSex;
use App\Enums\BirdStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBirdRequest extends FormRequest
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
        $birdId = $this->route('bird')?->id;

        return [
            'species_id' => ['sometimes', 'required', 'integer', 'exists:species,id'],
            'mutation_id' => ['sometimes', 'nullable', 'integer', 'exists:mutations,id'],
            'identifier' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
                Rule::unique('birds', 'identifier')
                    ->where(fn ($q) => $q->where('user_id', $this->user()?->id))
                    ->whereNull('deleted_at')
                    ->ignore($birdId),
            ],
            'sex' => ['sometimes', 'required', Rule::enum(BirdSex::class)],
            'status' => ['sometimes', 'required', Rule::enum(BirdStatus::class)],
            'hatched_on' => ['sometimes', 'nullable', 'date', 'before_or_equal:today'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }
}
