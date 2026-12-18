<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LocationUpdateRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:100'],
            'building' => ['required', 'string', 'max:100'],
            // Sprat je opcioni ceo broj; granice štite smallInteger kolonu od besmislenih vrednosti.
            'floor' => ['nullable', 'integer', 'between:-10,200'],
        ];
    }

    /**
     * Nazivi polja u porukama o greškama.
     */
    public function attributes(): array
    {
        return [
            'name' => 'naziv',
            'building' => 'zgrada',
            'floor' => 'sprat',
        ];
    }
}
