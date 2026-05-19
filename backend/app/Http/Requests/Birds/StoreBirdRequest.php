<?php

declare(strict_types=1);

namespace App\Http\Requests\Birds;

use App\Enums\BirdSex;
use App\Enums\BirdStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBirdRequest extends FormRequest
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
        return [
            'species_id' => ['required', 'integer', 'exists:species,id'],
            'mutation_id' => ['nullable', 'integer', 'exists:mutations,id'],
            'identifier' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('birds', 'identifier')
                    ->where(fn ($q) => $q->where('user_id', $this->user()?->id))
                    ->whereNull('deleted_at'),
            ],
            'sex' => ['required', Rule::enum(BirdSex::class)],
            'status' => ['required', Rule::enum(BirdStatus::class)],
            'hatched_on' => ['nullable', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
