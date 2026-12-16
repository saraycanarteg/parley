<?php

namespace App\Http\Controllers\Api;

use App\Contracts\DirectorioUsuarios;
use App\Http\Controllers\Controller;
use App\Http\Resources\UsuarioPublicoResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UsuarioController extends Controller
{
    public function __construct(private readonly DirectorioUsuarios $directorio) {}

    public function buscar(Request $request): JsonResponse
    {
        $datos = $request->validate(
            ['q' => ['required', 'string', 'min:2', 'max:50']],
            [
                'q.required' => 'Escribe qué buscar.',
                'q.min' => 'Escribe al menos 2 caracteres.',
                'q.max' => 'Usa como máximo 50 caracteres.',
            ],
        );

        $usuarios = $this->directorio->buscar($datos['q'], $request->user());

        return response()->json(UsuarioPublicoResource::collection($usuarios)->resolve($request));
    }
}
