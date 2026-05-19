<?php

declare(strict_types=1);

namespace App\Http\Requests\Clutches;

use App\Enums\ClutchStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClutchRequest extends FormRequest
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
            'laid_on' => ['required', 'date', 'before_or_equal:today'],
            'egg_count' => ['required', 'integer', 'min:0', 'max:30'],
            'hatched_count' => ['nullable', 'integer', 'min:0', 'max:30', 'lte:egg_count'],
            'status' => ['required', Rule::enum(ClutchStatus::class)],
            'hatched_on' => ['nullable', 'date', 'after_or_equal:laid_on', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
