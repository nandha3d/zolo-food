<?php

namespace App\Http\Requests;

use App\Rules\IniAmount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ItemRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'name'            => [
                'required',
                'string',
                'max:190',
                Rule::unique("items", "name")->whereNull('deleted_at')->ignore($this->route('item.id'))
            ],
            'item_category_id' => ['required', 'numeric', 'not_in:0'],
            'tax_id'           => ['nullable', 'numeric', 'not_in:0'],
            'item_type'        => ['required', 'numeric', 'not_in:0'],
            'price'            => ['required', new IniAmount()],
            'cost_price'       => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'is_featured'      => ['required', 'numeric', 'not_in:0'],
            'description'      => ['nullable', 'string', 'max:5000'],
            'caution'          => ['nullable', 'string', 'max:5000'],
            'calories_kcal'    => ['nullable', 'integer', 'min:0', 'max:5000'],
            'protein_g'        => ['nullable', 'integer', 'min:0', 'max:500'],
            'carbs_g'          => ['nullable', 'integer', 'min:0', 'max:500'],
            'fat_g'            => ['nullable', 'integer', 'min:0', 'max:500'],
            'fiber_g'          => ['nullable', 'integer', 'min:0', 'max:200'],
            'micronutrients'   => ['nullable'],
            'is_recipe'        => ['nullable', 'boolean'],
            'recipe_role'      => ['nullable', 'string', 'max:40'],
            'serving_size'     => ['nullable', 'string', 'max:60'],
            'status'           => ['required', 'numeric', 'max:24'],
            'order'            => ['required', 'numeric'],
            'variations'       => ['nullable', 'json'],
            'image'            => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    public function attributes()
    {
        return [
            'item_category_id' => strtolower(trans('all.label.item_category_id')),
            'tax_id'           => strtolower(trans('all.label.tax_id')),
        ];
    }
}
