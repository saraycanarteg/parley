<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Autenticador;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegistroRequest;
use App\Http\Resources\UsuarioResource;
use Illuminate\Http\JsonResponse;

class AuthController extends Controller
{
    public function __construct(private readonly Autenticador $autenticador) {}

    public function registro(RegistroRequest $request): JsonResponse
    {
        $datos = $request->validated();

        $usuario = $this->autenticador->registrar(
            $datos['nombre'],
            $datos['nombreUsuario'],
            $datos['email'],
            $datos['password'],
        );

        return response()->json(UsuarioResource::make($usuario)->resolve($request), 201);
    }
}
