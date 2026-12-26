<?php

namespace App\Http\Requests\Items;

use App\Enums\Category;
use App\Enums\Condition;
use App\Enums\District;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ItemIndexRequest extends FormRequest
{
    public const PAGE_SIZE = 12;

    public const MAX_SHOWN = 120;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'categoria' => ['nullable', 'array'],
            'categoria.*' => [Rule::enum(Category::class)],
            'estado' => ['nullable', 'array'],
            'estado.*' => [Rule::enum(Condition::class)],
            'distrito' => ['nullable', Rule::enum(District::class)],
            'reservados' => ['nullable', 'boolean'],
            'ordem' => ['nullable', Rule::in(['recentes', 'antigas'])],
            'mostrar' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array{q: string|null, categoria: list<string>, estado: list<string>, distrito: string|null, reservados: bool, ordem: string}
     */
    public function filters(): array
    {
        return [
            'q' => $this->validated('q'),
            'categoria' => array_values($this->validated('categoria') ?? []),
            'estado' => array_values($this->validated('estado') ?? []),
            'distrito' => $this->validated('distrito'),
            'reservados' => $this->has('reservados') ? $this->boolean('reservados') : true,
            'ordem' => $this->validated('ordem') ?? 'recentes',
        ];
    }

    public function shown(): int
    {
        $requested = (int) ($this->validated('mostrar') ?? self::PAGE_SIZE);

        return min(max($requested, self::PAGE_SIZE), self::MAX_SHOWN);
    }
}
