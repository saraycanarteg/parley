<?php

namespace App\Services\Google;

use App\Contracts\ProveedorGoogle;
use App\Exceptions\Auth\CredencialesInvalidas;
use GuzzleHttp\Exception\GuzzleException;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;

class GoogleSocialite implements ProveedorGoogle
{
    public function urlDeAutorizacion(string $estado): string
    {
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
        $proveedor = Socialite::driver('google');

        return $proveedor->stateless();
    }
}
