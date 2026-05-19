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
        $bird = $this->route('bird');
        $bird = $bird instanceof Bird ? $bird : null;
        $speciesId = $this->integer('species_id') ?: $bird?->species_id;
        $userId = $this->user()?->id;

        return [
            'species_id' => ['sometimes', 'required', 'integer', 'exists:species,id'],
            'mutation_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('mutations', 'id')->where(
                    fn ($q) => $q->where('species_id', $speciesId)
                ),
            ],
            'father_id' => [
                'sometimes', 'nullable', 'string', 'uuid',
                $this->parentRule(BirdSex::Male, $userId, $bird),
            ],
            'mother_id' => [
                'sometimes', 'nullable', 'string', 'uuid',
                $this->parentRule(BirdSex::Female, $userId, $bird),
            ],
            'clutch_id' => [
                'sometimes', 'nullable', 'string', 'uuid',
                function (string $attribute, mixed $value, Closure $fail) use ($userId): void {
                    $clutch = Clutch::query()->with('pair')->find($value);
                    if (! $clutch || $clutch->pair->user_id !== $userId) {
                        $fail('The selected clutch is invalid.');
                    }
                },
            ],
            'identifier' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
                Rule::unique('birds', 'identifier')
                    ->where(fn ($q) => $q->where('user_id', $userId))
                    ->whereNull('deleted_at')
                    ->ignore($bird?->id, 'id'),
            ],
            'sex' => ['sometimes', 'required', Rule::enum(BirdSex::class)],
            'status' => ['sometimes', 'required', Rule::enum(BirdStatus::class)],
            'hatched_on' => ['sometimes', 'nullable', 'date', 'before_or_equal:today'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }

    protected function parentRule(BirdSex $requiredSex, ?int $userId, ?Bird $current): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($requiredSex, $userId, $current): void {
            if ($current && $value === $current->id) {
                $fail('A bird cannot be its own parent.');

                return;
            }
            $parent = Bird::query()->find($value);
            if (! $parent || $parent->user_id !== $userId) {
                $fail('The selected '.$attribute.' is invalid.');

                return;
            }
            if ($parent->sex !== $requiredSex) {
                $fail('The '.str_replace('_id', '', $attribute).' must be a '.$requiredSex->value.' bird.');

                return;
            }
            if ($current && $this->createsCycle($current, $parent)) {
                $fail('The selected '.$attribute.' would create a lineage cycle.');
            }
        };
    }

    protected function createsCycle(Bird $current, Bird $candidate): bool
    {
        $stack = [$candidate];
        $seen = [];
        while ($node = array_pop($stack)) {
            if (isset($seen[$node->id])) {
                continue;
            }
            $seen[$node->id] = true;
            if ($node->father_id === $current->id || $node->mother_id === $current->id) {
                return true;
            }
            if ($node->father_id !== null && ($father = Bird::query()->find($node->father_id)) !== null) {
                $stack[] = $father;
            }
            if ($node->mother_id !== null && ($mother = Bird::query()->find($node->mother_id)) !== null) {
                $stack[] = $mother;
            }
        }

        return false;
    }
}
