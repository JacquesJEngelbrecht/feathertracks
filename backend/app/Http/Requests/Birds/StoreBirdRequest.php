<?php

declare(strict_types=1);

namespace App\Http\Requests\Birds;

use App\Enums\BirdSex;
use App\Enums\BirdStatus;
use App\Models\Bird;
use App\Models\Clutch;
use Closure;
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
        $userId = $this->user()?->id;

        return [
            'species_id' => ['required', 'integer', 'exists:species,id'],
            'mutation_id' => [
                'nullable',
                'integer',
                Rule::exists('mutations', 'id')->where(
                    fn ($q) => $q->where('species_id', $this->integer('species_id'))
                ),
            ],
            'father_id' => [
                'nullable', 'string', 'uuid',
                $this->parentRule(BirdSex::Male, $userId),
            ],
            'mother_id' => [
                'nullable', 'string', 'uuid',
                $this->parentRule(BirdSex::Female, $userId),
            ],
            'clutch_id' => [
                'nullable', 'string', 'uuid',
                function (string $attribute, mixed $value, Closure $fail) use ($userId): void {
                    $clutch = Clutch::query()->with('pair')->find($value);
                    if (! $clutch || $clutch->pair->user_id !== $userId) {
                        $fail('The selected clutch is invalid.');
                    }
                },
            ],
            'identifier' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('birds', 'identifier')
                    ->where(fn ($q) => $q->where('user_id', $userId))
                    ->whereNull('deleted_at'),
            ],
            'sex' => ['required', Rule::enum(BirdSex::class)],
            'status' => ['required', Rule::enum(BirdStatus::class)],
            'hatched_on' => ['nullable', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    protected function parentRule(BirdSex $requiredSex, ?int $userId): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($requiredSex, $userId): void {
            $parent = Bird::query()->find($value);
            if (! $parent || $parent->user_id !== $userId) {
                $fail('The selected '.$attribute.' is invalid.');

                return;
            }
            if ($parent->sex !== $requiredSex) {
                $fail('The '.str_replace('_id', '', $attribute).' must be a '.$requiredSex->value.' bird.');
            }
        };
    }
}
