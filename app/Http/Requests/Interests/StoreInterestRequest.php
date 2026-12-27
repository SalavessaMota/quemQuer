<?php

namespace App\Http\Requests\Interests;

use App\Enums\InterestStatus;
use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Validator;

class StoreInterestRequest extends FormRequest
{
    /**
     * Donors cannot request their own items, and only available items take requests.
     */
    public function authorize(): bool
    {
        /** @var Item $item */
        $item = $this->route('item');

        return ! $item->isOwnedBy($this->user())
            && $item->status === ItemStatus::Available
            && $item->isPublic()
            && ! $this->user()->hasBlockWith($item->user);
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
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $open = (int) config('moderation.max_pending_interests');

                if ($this->user()->interests()->where('status', InterestStatus::Pending)->count() >= $open) {
                    $validator->errors()->add('message', "Já tens {$open} pedidos à espera de resposta. Cancela um ou espera por uma resposta.");

                    return;
                }

                $limit = (int) config('moderation.daily_interests');

                if (RateLimiter::hit(self::dailyKey($this->user()), 86400) > $limit) {
                    $validator->errors()->add('message', "Podes enviar até {$limit} pedidos por dia. Volta a tentar amanhã.");
                }
            },
        ];
    }

    public static function dailyKey(User $user): string
    {
        return 'daily-interests:'.$user->id;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['message' => 'mensagem'];
    }
}
