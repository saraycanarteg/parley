<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FotoPerfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'foto' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'foto.required' => 'Elige una foto.',
            'foto.uploaded' => 'La foto pesa más de 2 MB o no se pudo subir.',
            'foto.max' => 'La foto pesa más de 2 MB.',
            'foto.image' => 'El archivo no es una imagen.',
            'foto.mimes' => 'Usa una foto JPG, PNG o WebP.',
            'foto.file' => 'El archivo no es válido.',
        ];
    }
}
