<?php

namespace App\Services\Google;

use App\Contracts\ProveedorGoogle;
use App\Exceptions\Auth\CredencialesInvalidas;
use GuzzleHttp\Exception\GuzzleException;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;

/**
 * Google con Socialite en modo stateless: no usa sesión, porque la API no tiene.
 * El parámetro state lo genera y lo comprueba GoogleController con una cookie.
 */
class GoogleSocialite implements ProveedorGoogle
{
    public function urlDeAutorizacion(string $estado): string
    {
        // select_account deja elegir la cuenta aunque ya haya una sesión de Google abierta
        return $this->proveedor()->with(['state' => $estado, 'prompt' => 'select_account'])->redirect()->getTargetUrl();
    }

    public function cuentaConCodigo(string $codigo): CuentaGoogle
    {
        $proveedor = $this->proveedor();

        try {
            $respuesta = $proveedor->getAccessTokenResponse($codigo);
            $usuario = $proveedor->userFromToken($respuesta['access_token']);
        } catch (GuzzleException) {
            throw new CredencialesInvalidas('No pudimos verificar tu cuenta de Google.');
        }

        return new CuentaGoogle(
            id: (string) $usuario->getId(),
            email: mb_strtolower((string) $usuario->getEmail()),
            emailVerificado: filter_var($usuario->user['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN),
            nombre: (string) ($usuario->getName() ?: $usuario->getEmail()),
            fotoUrl: $usuario->getAvatar(),
        );
    }

    private function proveedor(): GoogleProvider
    {
        /** @var GoogleProvider $proveedor */
        $proveedor = Socialite::driver('google');

        return $proveedor->stateless();
    }
}
