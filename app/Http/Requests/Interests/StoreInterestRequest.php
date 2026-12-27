<?php

namespace App\Http\Requests\Interests;

use App\Enums\ItemStatus;
use App\Models\Item;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreInterestRequest extends FormRequest
{
    /**
     * Donors cannot request their own items, and only available items take requests.
     */
    public function authorize(): bool
    {
        /** @var Item $item */
        $item = $this->route('item');

        return ! $item->isOwnedBy($this->user()) && $item->status === ItemStatus::Available;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'message' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['message' => 'mensagem'];
    }
}
