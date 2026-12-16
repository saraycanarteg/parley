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

    public function rules(): array
    {
        return [
            'clientMessageId' => ['required', 'uuid'],
            'contenido' => ['required', 'string', 'max:'.self::MAXIMO_CARACTERES],
        ];
    }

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
