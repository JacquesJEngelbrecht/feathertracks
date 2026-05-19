<?php

declare(strict_types=1);

namespace App\Http\Requests\HealthEvents;

use App\Enums\HealthEventType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateHealthEventRequest extends FormRequest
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
            'type' => ['sometimes', 'required', Rule::enum(HealthEventType::class)],
            'occurred_on' => ['sometimes', 'required', 'date', 'before_or_equal:today'],
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'vet_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'medication' => ['sometimes', 'nullable', 'string', 'max:255'],
            'dosage' => ['sometimes', 'nullable', 'string', 'max:255'],
            'weight_grams' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:100000'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }
}
