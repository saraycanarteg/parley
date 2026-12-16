<?php

namespace App\Services;

use App\Contracts\EstrategiaAutenticacion;
use App\Contracts\ProveedorGoogle;
use App\Contracts\UsuarioRepositorio;
use App\Exceptions\Auth\CredencialesInvalidas;
use App\Models\User;
use App\Services\Google\CuentaGoogle;
use Illuminate\Support\Str;

class AutenticacionGoogle implements EstrategiaAutenticacion
{
    public function __construct(
        private readonly ProveedorGoogle $google,
        private readonly UsuarioRepositorio $usuarios,
    ) {}

    public function metodo(): string
    {
        return 'google';
    }

    public function identificador(array $credenciales): ?string
    {
        return null;
    }

    public function autenticar(array $credenciales): User
    {
        $cuenta = $this->google->cuentaConCodigo($credenciales['codigo']);

        $usuario = $this->usuarios->buscarPorGoogleId($cuenta->id);
        if ($usuario !== null) {
            return $usuario;
        }

        if (! $cuenta->emailVerificado) {
            throw new CredencialesInvalidas('Google no verificó tu correo.');
        }

        $existente = $this->usuarios->buscarPorEmail($cuenta->email);
        if ($existente === null) {
            return $this->crearCuenta($cuenta);
        }

        if ($existente->google_id !== null) {
            throw new CredencialesInvalidas('Ese correo ya está vinculado a otra cuenta de Google.');
        }

        return $this->usuarios->vincularGoogle($existente, $cuenta->id, $this->foto($cuenta));
    }

    private function crearCuenta(CuentaGoogle $cuenta): User
    {
        return $this->usuarios->crear([
            'nombre' => Str::limit($cuenta->nombre, 80, ''),
            'nombre_usuario' => $this->nombreUsuarioLibre($cuenta->email),
            'email' => $cuenta->email,
            'google_id' => $cuenta->id,
            'foto_url' => $this->foto($cuenta),
        ]);
    }

    private function nombreUsuarioLibre(string $email): string
    {
        $base = Str::of(Str::before($email, '@'))->ascii()->lower()->replaceMatches('/[^a-z0-9_.]/', '')->limit(24, '')->toString();

        if (strlen($base) < 3) {
            $base = 'usuario';
        }

        $candidato = $base;
        while ($this->usuarios->existeNombreUsuario($candidato)) {
            $candidato = $base.random_int(10, 9999);
        }

        return $candidato;
    }

    private function foto(CuentaGoogle $cuenta): ?string
    {
        return $cuenta->fotoUrl !== null && strlen($cuenta->fotoUrl) <= 255 ? $cuenta->fotoUrl : null;
    }
}
