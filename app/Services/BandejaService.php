<?php

namespace App\Services;

use App\Contracts\Bandeja;
use App\Contracts\BandejaRepositorio;
use App\Enums\TipoConversacion;
use App\Models\User;
use Illuminate\Support\Carbon;

class BandejaService implements Bandeja
{
    public function __construct(private readonly BandejaRepositorio $bandeja) {}

    public function conversaciones(User $usuario): array
    {
        return $this->bandeja->conversacionesDe($usuario->id)
            ->map(fn (object $fila) => $this->formato($fila))
            ->values()
            ->all();
    }

    /** @return array<string, mixed> */
    private function formato(object $fila): array
    {
        $otro = $fila->tipo === TipoConversacion::Individual->value && $fila->otro_id !== null ? [
            'id' => (int) $fila->otro_id,
            'nombre' => $fila->otro_nombre,
            'nombreUsuario' => $fila->otro_nombre_usuario,
            'colorAvatar' => $fila->otro_color_avatar,
            'fotoUrl' => $fila->otro_foto_url,
        ] : null;

        return [
            'id' => (int) $fila->id,
            'tipo' => $fila->tipo,
            // El chat individual se llama como la otra persona
            'nombre' => $otro['nombre'] ?? $fila->nombre ?? 'Chat',
            'otroUsuario' => $otro,
            'ultimoSeq' => (int) $fila->ultimo_seq,
            'noLeidos' => (int) $fila->no_leidos,
            'leidoHastaSeq' => (int) $fila->leido_hasta_seq,
            'ultimoMensaje' => $fila->mensaje_id === null ? null : [
                'id' => (int) $fila->mensaje_id,
                'seq' => (int) $fila->mensaje_seq,
                'emisorId' => (int) $fila->mensaje_emisor_id,
                'emisorNombre' => $fila->mensaje_emisor_nombre,
                'contenido' => $fila->mensaje_contenido,
                'creadoEn' => $this->iso($fila->mensaje_creado_en),
            ],
            'creadaEn' => $this->iso($fila->created_at),
        ];
    }

    private function iso(string $momento): string
    {
        return Carbon::parse($momento, 'UTC')->toIso8601ZuluString('millisecond');
    }
}
