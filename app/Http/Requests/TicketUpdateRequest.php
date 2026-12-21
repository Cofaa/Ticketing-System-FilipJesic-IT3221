<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Izmena podataka o kvaru (naslov, opis, prioritet, kategorija, lokacija).
 *
 * Status, prijavilac i agent se ovde namerno NE primaju: status se menja samo kroz
 * akcije assign/claim/resolve/close/reopen/release (koje prate Ticket::TRANSITIONS),
 * a prijavilac i agent ne smeju da se podmetnu kroz formu.
 */
class TicketUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'priority' => ['required', Rule::in(array_keys(Ticket::PRIORITIES))],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'location_id' => ['required', 'integer', 'exists:locations,id'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'naslov',
            'description' => 'opis problema',
            'priority' => 'prioritet',
            'category_id' => 'kategorija',
            'location_id' => 'lokacija',
        ];
    }
}
