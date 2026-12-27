<?php

namespace App\Http\Requests\Items;

use App\Enums\Category;
use App\Enums\Condition;
use App\Enums\District;
use App\Models\Item;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreItemRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...self::detailRules(),
            'photos' => ['required', 'array', 'min:1', 'max:'.Item::MAX_PHOTOS],
            'photos.*' => self::photoRules(),
            'rules' => ['accepted'],
        ];
    }

    /**
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                // Only a donation that is otherwise valid uses up one of the day's slots.
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $limit = (int) config('moderation.daily_items');

                if (RateLimiter::hit(self::dailyKey($this->user()), 86400) > $limit) {
                    $validator->errors()->add('limit', "Podes publicar até {$limit} doações por dia. Volta a tentar amanhã.");
                }
            },
        ];
    }

    public static function dailyKey(User $user): string
    {
        return 'daily-items:'.$user->id;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rules.accepted' => 'Para publicar tens de aceitar as Regras das doações.',
        ];
    }

    /**
     * @return array<string, array<mixed>>
     */
    public static function detailRules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:2000'],
            'category' => ['required', Rule::enum(Category::class)],
            'condition' => ['required', Rule::enum(Condition::class)],
            'district' => ['required', Rule::enum(District::class)],
            'locality' => ['nullable', 'string', 'max:80'],
        ];
    }

    /**
     * @return list<string>
     */
    public static function photoRules(): array
    {
        return ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=6000,max_height=6000'];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return self::attributeNames();
    }

    /**
     * @return array<string, string>
     */
    public static function attributeNames(): array
    {
        return [
            'title' => 'título',
            'description' => 'descrição',
            'category' => 'categoria',
            'condition' => 'estado',
            'district' => 'distrito',
            'locality' => 'localidade',
            'photos' => 'fotos',
            'photos.*' => 'foto',
        ];
    }
}
