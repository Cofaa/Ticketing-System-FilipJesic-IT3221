<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TicketStoreRequest extends FormRequest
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
     *
     * Status i prijavilac se ne šalju iz forme: kontroler ih postavlja sam
     * (status je "open", prijavilac je prijavljeni korisnik).
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'priority' => ['required', Rule::in(array_keys(Ticket::PRIORITIES))],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }

    /**
     * Nazivi polja u porukama o greškama.
     */
    public function attributes(): array
    {
        return [
            'title' => 'naslov',
            'description' => 'opis problema',
            'priority' => 'prioritet',
            'category_id' => 'kategorija',
            'location_id' => 'lokacija',
            'attachment' => 'prilog',
        ];
    }
}
