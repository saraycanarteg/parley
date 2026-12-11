<?php

namespace App\Http\Controllers\Api;

use App\Contracts\GestorPerfil;
use App\Http\Controllers\Controller;
use App\Http\Requests\ActualizarPerfilRequest;
use App\Http\Requests\FotoPerfilRequest;
use App\Http\Resources\UsuarioResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PerfilController extends Controller
{
    public function __construct(private readonly GestorPerfil $perfil) {}

    public function mostrar(Request $request): JsonResponse
    {
        return response()->json(UsuarioResource::make($request->user())->resolve($request));
    }

    public function actualizar(ActualizarPerfilRequest $request): JsonResponse
    {
        $usuario = $this->perfil->actualizar($request->user(), $request->validated());

        return response()->json(UsuarioResource::make($usuario)->resolve($request));
    }

    public function foto(FotoPerfilRequest $request): JsonResponse
    {
        $usuario = $this->perfil->cambiarFoto($request->user(), $request->file('foto'));

        return response()->json(UsuarioResource::make($usuario)->resolve($request));
    }
}
