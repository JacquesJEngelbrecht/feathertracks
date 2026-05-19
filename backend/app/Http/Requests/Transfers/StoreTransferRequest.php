<?php

declare(strict_types=1);

namespace App\Http\Requests\Transfers;

use App\Enums\TransferType;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransferRequest extends FormRequest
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
        $type = TransferType::tryFrom((string) $this->input('type'));

        return [
            'type' => ['required', Rule::enum(TransferType::class)],
            'to_user_id' => [
                $type?->requiresRecipient() ? 'required' : 'prohibited',
                'nullable',
                'integer',
                'exists:users,id',
                'different:from_user_id',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $userId = $this->user()?->id;
                    if ($value !== null && $userId !== null && (int) $value === (int) $userId) {
                        $fail('You cannot transfer a bird to yourself.');
                    }
                },
            ],
            'occurred_on' => ['required', 'date', 'before_or_equal:today'],
            'price_cents' => [
                $type === TransferType::Sale ? 'required' : 'prohibited',
                'nullable', 'integer', 'min:0', 'max:1000000000',
            ],
            'currency' => [
                $type === TransferType::Sale ? 'required' : 'prohibited',
                'nullable', 'string', 'size:3',
            ],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
