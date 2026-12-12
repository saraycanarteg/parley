<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RetirarParticipanteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'usuarioId' => ['required', 'integer', 'min:1'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'usuarioId.required' => 'Elige a quién quieres retirar.',
            'usuarioId.integer' => 'usuarioId debe ser un número entero.',
            'usuarioId.min' => 'usuarioId debe ser 1 o mayor.',
        ];
    }
}
