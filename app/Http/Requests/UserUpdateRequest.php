<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class UserUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            // ignore(): korisnik sme da zadrži svoj email; zauzet je samo ako ga ima neko drugi.
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->route('user'))],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            // Prazna lozinka znači "ne menjaj"; ako je uneta, važe ista pravila kao pri kreiranju.
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ];
    }

    /**
     * Admin ne sme sebi da promeni ulogu: tako ne može slučajno da ostane bez
     * admin prava, a sistem uvek ima bar jednog admina (onog koji je prijavljen).
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $user = $this->route('user');

                if ($user->is($this->user()) && $this->input('role') !== $user->role) {
                    $validator->errors()->add('role', 'Ne možete promeniti sopstvenu ulogu.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return (new UserStoreRequest)->attributes();
    }
}
