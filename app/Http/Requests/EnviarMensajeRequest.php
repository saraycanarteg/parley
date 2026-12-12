<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EnviarMensajeRequest extends FormRequest
{
    public const MAXIMO_CARACTERES = 2000;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            // UUID que genera el cliente: reintentar con el mismo no duplica el mensaje
            'clientMessageId' => ['required', 'uuid'],
            // Los espacios de los extremos se recortan antes: un mensaje solo con espacios no pasa
            'contenido' => ['required', 'string', 'max:'.self::MAXIMO_CARACTERES],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'clientMessageId.required' => 'Falta el clientMessageId del mensaje.',
            'clientMessageId.uuid' => 'clientMessageId debe ser un UUID.',
            'contenido.required' => 'Escribe un mensaje.',
            'contenido.string' => 'El mensaje debe ser texto.',
            'contenido.max' => 'El mensaje puede tener hasta 2 000 caracteres.',
        ];
    }
}
