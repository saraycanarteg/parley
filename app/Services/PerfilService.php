<?php

namespace App\Services;

use App\Contracts\GestorPerfil;
use App\Contracts\UsuarioRepositorio;
use App\Models\User;
use Illuminate\Contracts\Filesystem\Factory as Discos;
use Illuminate\Http\UploadedFile;

class PerfilService implements GestorPerfil
{
    /** Las fotos subidas por los usuarios se sirven desde public/storage (php artisan storage:link). */
    private const CARPETA = 'fotos';

    private const PREFIJO_URL = '/storage/fotos/';

    /** Campo de la API => columna */
    private const CAMPOS = [
        'nombre' => 'nombre',
        'mensajeEstado' => 'mensaje_estado',
        'colorAvatar' => 'color_avatar',
    ];

    public function __construct(
        private readonly UsuarioRepositorio $usuarios,
        private readonly Discos $discos,
    ) {}

    public function actualizar(User $usuario, array $cambios): User
    {
        $datos = [];

        foreach (self::CAMPOS as $campo => $columna) {
            if (array_key_exists($campo, $cambios)) {
                $datos[$columna] = $cambios[$campo];
            }
        }

        return $this->usuarios->actualizar($usuario, $datos);
    }

    public function cambiarFoto(User $usuario, UploadedFile $foto): User
    {
        $disco = $this->discos->disk('public');

        // El nombre del archivo lo pone Laravel (aleatorio y con la extensión según el contenido):
        // nunca se usa el que manda el navegador
        $ruta = $foto->store(self::CARPETA, 'public');
        $anterior = $usuario->foto_url;

        $usuario = $this->usuarios->actualizar($usuario, ['foto_url' => '/storage/'.$ruta]);

        // Solo se borran las fotos propias: la de Google es una URL de afuera
        if ($anterior !== null && str_starts_with($anterior, self::PREFIJO_URL)) {
            $disco->delete(self::CARPETA.'/'.basename($anterior));
        }

        return $usuario;
    }
}
