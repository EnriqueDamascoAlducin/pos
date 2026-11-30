<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Actualización masiva del % de ganancia: sobre los productos seleccionados
 * o sobre todos los que cumplen el filtro del listado.
 */
class ProfitMarginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('products.manage');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'percent' => ['required', 'decimal:0,2', 'min:0', 'max:1000'],
            'scope' => ['required', Rule::in(['selected', 'filtered'])],
            'ids' => ['exclude_unless:scope,selected', 'required', 'array', 'min:1', 'max:5000'],
            'ids.*' => ['exclude_unless:scope,selected', 'integer'],
            'search' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['percent' => '% de ganancia', 'ids' => 'productos'];
    }

    /**
     * @return Builder<Product>
     */
    public function products(): Builder
    {
        if ($this->validated('scope') === 'selected') {
            return Product::query()->whereKey($this->validated('ids'));
        }

        return Product::query()
            ->search($this->validated('search'))
            ->when($this->validated('category_id'), fn ($q, $id) => $q->where('category_id', $id));
    }

    public function percent(): string
    {
        return (string) $this->validated('percent');
    }
}
