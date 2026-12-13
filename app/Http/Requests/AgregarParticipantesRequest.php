<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AgregarParticipantesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'usuarioIds' => ['required', 'array', 'min:1', 'max:'.(CrearGrupoRequest::MAXIMO_MIEMBROS - 1)],
            'usuarioIds.*' => ['integer', 'min:1', 'distinct'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'usuarioIds.required' => 'Elige al menos una persona.',
            'usuarioIds.array' => 'usuarioIds debe ser una lista de ids.',
            'usuarioIds.min' => 'Elige al menos una persona.',
            'usuarioIds.max' => 'Puedes agregar hasta 99 personas a la vez.',
            'usuarioIds.*.integer' => 'Cada persona debe ser un id numérico.',
            'usuarioIds.*.min' => 'Cada persona debe ser un id numérico.',
            'usuarioIds.*.distinct' => 'Hay personas repetidas.',
        ];
    }
}
