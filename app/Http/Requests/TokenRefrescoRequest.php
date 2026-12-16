<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Cuerpo de /auth/refresh y /auth/logout: el token de refresco que entregó el login. */
class TokenRefrescoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'tokenRefresco' => ['required', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => 'Este campo es obligatorio.',
            'string' => 'Este campo debe ser texto.',
            'max' => 'Usa como máximo :max caracteres.',
        ];
    }
}
