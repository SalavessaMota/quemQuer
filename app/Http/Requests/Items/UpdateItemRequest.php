<?php

namespace App\Http\Requests\Items;

use App\Models\Item;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->item());
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...StoreItemRequest::detailRules(),
            'photos' => ['nullable', 'array', 'max:'.Item::MAX_PHOTOS],
            'photos.*' => StoreItemRequest::photoRules(),
            'remove_photos' => ['nullable', 'array'],
            'remove_photos.*' => ['integer'],
        ];
    }

    /**
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $remaining = $this->item()->photos()->whereNotIn('id', $this->removedPhotoIds())->count();
                $total = $remaining + count($this->file('photos', []));

                if ($total < 1) {
                    $validator->errors()->add('photos', 'A doação tem de ficar com pelo menos uma foto.');
                } elseif ($total > Item::MAX_PHOTOS) {
                    $validator->errors()->add('photos', 'Cada doação pode ter no máximo '.Item::MAX_PHOTOS.' fotos.');
                }
            },
        ];
    }

    /**
     * @return list<int>
     */
    public function removedPhotoIds(): array
    {
        return array_values(array_map(intval(...), (array) $this->input('remove_photos', [])));
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return StoreItemRequest::attributeNames();
    }

    private function item(): Item
    {
        /** @var Item */
        return $this->route('item');
    }
}
