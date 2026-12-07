<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegistroRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** El correo y el nombre de usuario se guardan en minúsculas. */
    protected function prepareForValidation(): void
    {
        foreach (['nombreUsuario', 'email'] as $campo) {
            if (is_string($this->input($campo))) {
                $this->merge([$campo => mb_strtolower($this->input($campo))]);
            }
        }
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:80'],
            'nombreUsuario' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9_.]+$/'],
            'email' => ['required', 'string', 'email', 'max:255'],
            // Mínimo 8, una mayúscula y un número. bcrypt solo usa los primeros 72 bytes.
            'password' => ['required', 'string', 'min:8', 'max:72', 'regex:/\p{Lu}/u', 'regex:/\d/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => 'Este campo es obligatorio.',
            'string' => 'Este campo debe ser texto.',
            'email' => 'Escribe un correo válido.',
            'max' => 'Usa como máximo :max caracteres.',
            'nombreUsuario.min' => 'Usa al menos 3 caracteres.',
            'nombreUsuario.regex' => 'Usa solo letras sin tilde, números, punto o guion bajo.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.regex' => 'La contraseña necesita al menos una mayúscula y un número.',
        ];
    }
}
