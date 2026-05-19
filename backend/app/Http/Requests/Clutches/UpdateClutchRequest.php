<?php

declare(strict_types=1);

namespace App\Http\Requests\Clutches;

use App\Enums\ClutchStatus;
use App\Models\Clutch;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClutchRequest extends FormRequest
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
        $clutch = $this->route('clutch');
        $effectiveEggCount = $this->has('egg_count')
            ? (int) $this->input('egg_count')
            : (int) ($clutch instanceof Clutch ? $clutch->egg_count : 0);

        return [
            'laid_on' => ['sometimes', 'required', 'date', 'before_or_equal:today'],
            'egg_count' => ['sometimes', 'required', 'integer', 'min:0', 'max:30'],
            'hatched_count' => [
                'sometimes',
                'nullable',
                'integer',
                'min:0',
                'max:30',
                function (string $attribute, mixed $value, Closure $fail) use ($effectiveEggCount): void {
                    if ($value !== null && (int) $value > $effectiveEggCount) {
                        $fail('The hatched count must not exceed the egg count.');
                    }
                },
            ],
            'status' => ['sometimes', 'required', Rule::enum(ClutchStatus::class)],
            'hatched_on' => ['sometimes', 'nullable', 'date', 'after_or_equal:laid_on', 'before_or_equal:today'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }
}
