<?php

// Datos para las pruebas 4 y 5 (Jeancarlo). Crea dos usuarios de prueba, una conversación individual entre
// ellos y N mensajes; al terminar, `limpiar` borra todo lo creado. Escribe JSON en la salida.
//
//   docker compose exec app php tests/carga/sembrar.php sembrar 10000
//   docker compose exec app php tests/carga/sembrar.php agregar <conversacionId> <emisorId> <mensajes>
//   docker compose exec app php tests/carga/sembrar.php limpiar <conversacionId> <idA> <idB>

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$accion = $argv[1] ?? '';

if ($accion === 'limpiar') {
    [, , $conversacionId, $idA, $idB] = $argv;

    DB::transaction(function () use ($conversacionId, $idA, $idB) {
        DB::table('conversaciones')->where('id', $conversacionId)->update(['ultimo_mensaje_id' => null]);
        DB::table('conversaciones')->where('id', $conversacionId)->delete(); // mensajes y participantes en cascada
        DB::table('eventos_sistema')->whereIn('user_id', [$idA, $idB])->delete();
        DB::table('users')->whereIn('id', [$idA, $idB])->delete();
    });

    echo json_encode(['limpio' => true]).PHP_EOL;

    exit(0);
}

if ($accion === 'agregar') {
    // Mensajes que llegan mientras alguien está desconectado (prueba 5)
    [, , $conversacionId, $emisorId, $cantidad] = $argv;

    $rango = DB::transaction(function () use ($conversacionId, $emisorId, $cantidad) {
        $hasta = DB::table('conversaciones')->where('id', $conversacionId)->lockForUpdate()->value('ultimo_seq');
        $seqs = range($hasta + 1, $hasta + (int) $cantidad);

        DB::table('mensajes')->insert(array_map(fn (int $seq) => [
            'conversacion_id' => $conversacionId,
            'emisor_id' => $emisorId,
            'seq' => $seq,
            'client_message_id' => (string) Str::uuid(),
            'contenido' => "Mensaje durante el corte número {$seq}",
        ], $seqs));
        DB::table('conversaciones')->where('id', $conversacionId)->update(['ultimo_seq' => end($seqs)]);

        return [$seqs[0], end($seqs)];
    });

    echo json_encode(['desdeSeq' => $rango[0], 'hastaSeq' => $rango[1]]).PHP_EOL;

    exit(0);
}

if ($accion !== 'sembrar') {
    fwrite(STDERR, "Uso: sembrar <mensajes> | agregar <conversacionId> <emisorId> <mensajes> | limpiar <conversacionId> <idA> <idB>\n");

    exit(1);
}

$cantidad = (int) ($argv[2] ?? 10000);
$marca = Str::lower(Str::random(6));
$password = 'Carga'.Str::random(10).'1';

$resultado = DB::transaction(function () use ($cantidad, $marca, $password) {
    $ahora = now();
    $usuarios = [];

    foreach (['a', 'b'] as $letra) {
        $email = "carga.{$marca}.{$letra}@parley.test";
        $id = DB::table('users')->insertGetId([
            'nombre' => "Carga {$letra}",
            'nombre_usuario' => "carga_{$marca}_{$letra}",
            'email' => $email,
            'password' => Hash::make($password),
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ]);
        $usuarios[] = ['id' => $id, 'email' => $email];
    }

    [$a, $b] = $usuarios;
    $conversacionId = DB::table('conversaciones')->insertGetId([
        'tipo' => 'INDIVIDUAL',
        'creador_id' => $a['id'],
        'clave_individual' => min($a['id'], $b['id']).':'.max($a['id'], $b['id']),
        'ultimo_seq' => $cantidad,
        'created_at' => $ahora,
        'updated_at' => $ahora,
    ]);

    DB::table('participantes')->insert([
        ['conversacion_id' => $conversacionId, 'user_id' => $a['id']],
        ['conversacion_id' => $conversacionId, 'user_id' => $b['id']],
    ]);

    // Los dos se turnan para escribir; se insertan en bloques de 1 000
    foreach (array_chunk(range(1, $cantidad), 1000) as $bloque) {
        DB::table('mensajes')->insert(array_map(fn (int $seq) => [
            'conversacion_id' => $conversacionId,
            'emisor_id' => $seq % 2 ? $a['id'] : $b['id'],
            'seq' => $seq,
            'client_message_id' => (string) Str::uuid(),
            'contenido' => "Mensaje de carga número {$seq}",
        ], $bloque));
    }

    $ultimo = DB::table('mensajes')->where('conversacion_id', $conversacionId)->where('seq', $cantidad)->value('id');
    DB::table('conversaciones')->where('id', $conversacionId)
        ->update(['ultimo_mensaje_id' => $ultimo, 'ultimo_mensaje_en' => $ahora]);

    return ['conversacionId' => $conversacionId, 'mensajes' => $cantidad, 'usuarios' => $usuarios];
});

echo json_encode($resultado + ['password' => $password]).PHP_EOL;
