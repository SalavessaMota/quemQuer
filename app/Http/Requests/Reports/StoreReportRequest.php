<?php

namespace App\Http\Requests\Reports;

use App\Enums\ReportReason;
use App\Models\Interest;
use App\Models\Item;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreReportRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['item', 'user'])],
            'id' => ['required', 'integer'],
            'reason' => ['required', Rule::enum(ReportReason::class)],
            'details' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isEmpty() && $this->target() === null) {
                    $validator->errors()->add('reason', 'Não é possível denunciar isto.');
                }
            },
        ];
    }

    /**
     * The donation or account being reported, when the user may report it:
     * a public donation of someone else, or a person they share a request with.
     */
    public function target(): Item|User|null
    {
        $reporter = $this->user();
        $id = $this->integer('id');

        if ($this->input('type') === 'item') {
            $item = Item::query()->with('user')->find($id);

            return $item !== null && $item->isPublic() && ! $item->isOwnedBy($reporter) ? $item : null;
        }

        if ($id === $reporter->id) {
            return null;
        }

        $sharesRequest = Interest::query()
            ->where(fn (Builder $query) => $query
                ->where('user_id', $id)
                ->whereHas('item', fn (Builder $query) => $query->where('user_id', $reporter->id)))
            ->orWhere(fn (Builder $query) => $query
                ->where('user_id', $reporter->id)
                ->whereHas('item', fn (Builder $query) => $query->where('user_id', $id)))
            ->exists();

        return $sharesRequest ? User::query()->find($id) : null;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['reason' => 'motivo', 'details' => 'detalhes'];
    }
}
