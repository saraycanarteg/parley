<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Autenticador;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegistroRequest;
use App\Http\Requests\TokenRefrescoRequest;
use App\Http\Resources\UsuarioResource;
use App\Models\User;
use App\Services\AutenticacionCorreo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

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

    public function login(LoginRequest $request, AutenticacionCorreo $estrategia): JsonResponse
    {
        $sesion = $this->autenticador->iniciarSesion($estrategia, $request->validated(), $request->ip(), $request->userAgent());

        return $this->respuestaDeSesion($sesion, $request);
    }

    public function refresh(TokenRefrescoRequest $request): JsonResponse
    {
        $sesion = $this->autenticador->renovar($request->validated('tokenRefresco'), $request->ip(), $request->userAgent());

        return $this->respuestaDeSesion($sesion, $request);
    }

    public function logout(TokenRefrescoRequest $request): Response
    {
        $this->autenticador->cerrarSesion($request->validated('tokenRefresco'));

        return response()->noContent();
    }

    /** @param  array{usuario: User, tokenAcceso: string, tokenRefresco: string, expiraEn: int}  $sesion */
    private function respuestaDeSesion(array $sesion, Request $request): JsonResponse
    {
        return response()->json([
            'tokenAcceso' => $sesion['tokenAcceso'],
            'tokenRefresco' => $sesion['tokenRefresco'],
            'tipo' => 'Bearer',
            'expiraEn' => $sesion['expiraEn'],
            'usuario' => UsuarioResource::make($sesion['usuario'])->resolve($request),
        ]);
    }
}
