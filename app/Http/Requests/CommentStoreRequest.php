<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CommentStoreRequest extends FormRequest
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
     * Autor komentara se ne šalje iz forme: to je uvek prijavljeni korisnik.
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string'],
            'ticket_id' => ['required', 'integer', 'exists:tickets,id'],
        ];
    }

    public function attributes(): array
    {
        return [
            'body' => 'komentar',
        ];
    }
}
