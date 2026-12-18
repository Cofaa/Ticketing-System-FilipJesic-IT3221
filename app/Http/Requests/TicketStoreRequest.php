<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use App\Models\User;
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
     * Status se ne šalje iz forme: kontroler ga postavlja sam.
     *
     * user_id (prijavilac):
     *  - agent otvara tiket u ime korisnika (npr. korisnik je javio telefonom),
     *    pa mora da izabere postojećeg korisnika sa ulogom "user";
     *  - svi ostali ne smeju da ga pošalju (prohibited): prijavilac je uvek
     *    onaj ko je prijavljen, pa niko ne može da prijavi kvar u tuđe ime.
     */
    public function rules(): array
    {
        $userRule = $this->user()->isAgent()
            ? ['required', 'integer', Rule::exists('users', 'id')->where('role', User::ROLE_USER)]
            : ['prohibited'];

        return [
            'user_id' => $userRule,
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
            'user_id' => 'korisnik koji prijavljuje kvar',
            'title' => 'naslov',
            'description' => 'opis problema',
            'priority' => 'prioritet',
            'category_id' => 'kategorija',
            'location_id' => 'lokacija',
            'attachment' => 'prilog',
        ];
    }
}
