<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CrearGrupoRequest extends FormRequest
{
    // Un grupo tiene hasta 100 miembros: el creador y 99 personas más
    public const MAXIMO_MIEMBROS = 100;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:80'],
            'participantes' => ['required', 'array', 'min:2', 'max:'.(self::MAXIMO_MIEMBROS - 1)],
            'participantes.*' => ['integer', 'min:1', 'distinct'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nombre.required' => 'Ponle un nombre al grupo.',
            'nombre.string' => 'El nombre debe ser texto.',
            'nombre.max' => 'El nombre puede tener hasta 80 caracteres.',
            'participantes.required' => 'Elige al menos 2 personas.',
            'participantes.array' => 'participantes debe ser una lista de ids.',
            'participantes.min' => 'Elige al menos 2 personas.',
            'participantes.max' => 'Un grupo puede tener hasta 100 personas: tú y 99 más.',
            'participantes.*.integer' => 'Cada participante debe ser un id numérico.',
            'participantes.*.min' => 'Cada participante debe ser un id numérico.',
            'participantes.*.distinct' => 'Hay personas repetidas.',
        ];
    }
}
