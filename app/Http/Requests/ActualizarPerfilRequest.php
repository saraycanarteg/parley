<?php

namespace App\Http\Requests;

use App\Enums\ColorAvatar;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActualizarPerfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'nombre' => ['sometimes', 'required', 'string', 'max:80'],
            // Vacío (o null) borra el mensaje
            'mensajeEstado' => ['sometimes', 'nullable', 'string', 'max:140'],
            'colorAvatar' => ['sometimes', 'required', Rule::enum(ColorAvatar::class)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => 'Este campo es obligatorio.',
            'string' => 'Este campo debe ser texto.',
            'nombre.max' => 'Usa como máximo :max caracteres.',
            'mensajeEstado.max' => 'El mensaje puede tener hasta :max caracteres.',
            'colorAvatar.enum' => 'Elige uno de los colores de la lista.',
        ];
    }
}
