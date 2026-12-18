<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            // Naziv mora biti jedinstven, ali kategorija koja se menja sme da zadrži svoj naziv.
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($this->route('category'))],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Nazivi polja u porukama o greškama.
     */
    public function attributes(): array
    {
        return [
            'name' => 'naziv',
            'description' => 'opis',
        ];
    }
}
