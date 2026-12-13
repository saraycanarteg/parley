<?php

namespace Tests\Feature;

use App\Contracts\EmisorTokens;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PerfilTest extends TestCase
{
    use RefreshDatabase;

    private const NOMBRE = 'Ana Pérez';

    private const RUTA_PERFIL = '/api/perfil';

    private const RUTA_FOTO = '/api/perfil/foto';

    private const NOMBRE_CAMBIADO = 'Ana María';

    private const ESTADO_CAMBIADO = 'En clase';

    private const NOMBRE_NUEVO = 'Ana Nueva';

    private const CARPETA_FOTOS = 'fotos/';

    /** Imágenes mínimas de verdad (la imagen de Docker no trae GD para fabricarlas). */
    private const IMAGENES = [
        'png' => 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==',
        'gif' => 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7',
        'jpg' => '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=',
        'webp' => 'UklGRhoAAABXRUJQVlA4TA0AAAAvAAAAEAcQERGIiP4HAA==',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        config(['jwt.secret' => Str::random(64)]);
        Storage::fake('public');
    }

    private function usuario(array $datos = []): User
    {
        return User::factory()->create($datos + ['nombre' => self::NOMBRE, 'color_avatar' => 'limon', 'mensaje_estado' => 'Disponible']);
    }

    private function como(User $usuario)
    {
        // El guard recuerda al usuario de la petición anterior; cada petición debe empezar de cero
        $this->app['auth']->forgetGuards();

        return $this->withToken($this->app->make(EmisorTokens::class)->emitirAcceso($usuario));
    }

    /** Un archivo de verdad en disco, como llega de un navegador. El tipo sale de su contenido, no del nombre. */
    private function archivo(string $contenido, string $nombre): UploadedFile
    {
        $ruta = tempnam(sys_get_temp_dir(), 'parley');
        file_put_contents($ruta, $contenido);

        return new UploadedFile($ruta, $nombre, null, null, true);
    }

    /** Una imagen válida del formato de la extensión, rellena hasta pesar $kb si hace falta. */
    private function imagen(string $nombre = 'foto.png', int $kb = 0): UploadedFile
    {
        $contenido = base64_decode(self::IMAGENES[pathinfo($nombre, PATHINFO_EXTENSION)]);

        return $this->archivo($kb > 0 ? str_pad($contenido, $kb * 1024, "\0") : $contenido, $nombre);
    }

    private function subir(User $usuario, UploadedFile $foto)
    {
        return $this->como($usuario)->post(self::RUTA_FOTO, ['foto' => $foto], ['Accept' => 'application/json']);
    }

    // ---- Ver ----

    public function test_muestra_el_perfil_de_quien_pregunta(): void
    {
        $usuario = $this->usuario(['foto_url' => '/storage/fotos/ana.jpg']);

        $this->como($usuario)->getJson(self::RUTA_PERFIL)
            ->assertOk()
            ->assertExactJson([
                'id' => $usuario->id,
                'nombre' => self::NOMBRE,
                'nombreUsuario' => $usuario->nombre_usuario,
                'email' => $usuario->email,
                'rol' => 'USUARIO',
                'colorAvatar' => 'limon',
                'fotoUrl' => '/storage/fotos/ana.jpg',
                'mensajeEstado' => 'Disponible',
            ]);
    }

    public function test_sin_token_no_hay_perfil(): void
    {
        $this->getJson(self::RUTA_PERFIL)->assertUnauthorized();
        $this->putJson(self::RUTA_PERFIL, ['nombre' => 'X'])->assertUnauthorized();
        $this->postJson(self::RUTA_FOTO)->assertUnauthorized();
    }

    // ---- Editar ----

    public function test_cambia_el_nombre_el_mensaje_y_el_color(): void
    {
        $usuario = $this->usuario();

        $this->como($usuario)->putJson(self::RUTA_PERFIL, ['nombre' => self::NOMBRE_CAMBIADO, 'mensajeEstado' => self::ESTADO_CAMBIADO, 'colorAvatar' => 'cielo'])
            ->assertOk()
            ->assertJson(['id' => $usuario->id, 'nombre' => self::NOMBRE_CAMBIADO, 'mensajeEstado' => self::ESTADO_CAMBIADO, 'colorAvatar' => 'cielo']);

        $usuario->refresh();
        $this->assertSame(self::NOMBRE_CAMBIADO, $usuario->nombre);
        $this->assertSame(self::ESTADO_CAMBIADO, $usuario->mensaje_estado);
        $this->assertSame('cielo', $usuario->color_avatar->value);
    }

    public function test_cambia_solo_lo_que_llega(): void
    {
        $usuario = $this->usuario();

        $this->como($usuario)->putJson(self::RUTA_PERFIL, ['mensajeEstado' => 'Ocupada'])->assertOk();

        $usuario->refresh();
        $this->assertSame('Ocupada', $usuario->mensaje_estado);
        $this->assertSame(self::NOMBRE, $usuario->nombre);
        $this->assertSame('limon', $usuario->color_avatar->value);
    }

    public function test_un_mensaje_vacio_o_null_borra_el_mensaje(): void
    {
        $usuario = $this->usuario();

        $this->como($usuario)->putJson(self::RUTA_PERFIL, ['mensajeEstado' => ''])->assertOk()->assertJson(['mensajeEstado' => null]);
        $this->assertNull($usuario->refresh()->mensaje_estado);

        $usuario->update(['mensaje_estado' => 'Otra vez']);
        $this->como($usuario)->putJson(self::RUTA_PERFIL, ['mensajeEstado' => null])->assertOk();
        $this->assertNull($usuario->refresh()->mensaje_estado);
    }

    public function test_sin_cambios_responde_el_perfil_tal_cual(): void
    {
        $usuario = $this->usuario();

        $this->como($usuario)->putJson(self::RUTA_PERFIL, [])->assertOk()->assertJson(['nombre' => self::NOMBRE, 'mensajeEstado' => 'Disponible']);
    }

    public function test_no_deja_cambiar_el_rol_el_correo_ni_el_nombre_de_usuario(): void
    {
        $usuario = $this->usuario(['email' => 'ana@parley.test', 'nombre_usuario' => 'ana']);

        $this->como($usuario)->putJson(self::RUTA_PERFIL, [
            'nombre' => self::NOMBRE_NUEVO,
            'rol' => 'ADMINISTRADOR',
            'email' => 'otro@parley.test',
            'nombreUsuario' => 'otro',
            'suspendido_en' => null,
            'foto_url' => 'https://malo.test/x.png',
        ])->assertOk();

        $usuario->refresh();
        $this->assertSame(self::NOMBRE_NUEVO, $usuario->nombre);
        $this->assertSame('USUARIO', $usuario->rol->value);
        $this->assertSame('ana@parley.test', $usuario->email);
        $this->assertSame('ana', $usuario->nombre_usuario);
        $this->assertNull($usuario->foto_url);
    }

    public function test_solo_cambia_el_perfil_de_quien_tiene_el_token(): void
    {
        $ana = $this->usuario();
        $beto = $this->usuario(['nombre' => 'Beto']);

        $this->como($ana)->putJson(self::RUTA_PERFIL, ['nombre' => self::NOMBRE_NUEVO])->assertOk();

        $this->assertSame('Beto', $beto->refresh()->nombre);
    }

    public function test_valida_los_campos(): void
    {
        $this->como($this->usuario())->putJson(self::RUTA_PERFIL, [
            'nombre' => str_repeat('n', 81),
            'mensajeEstado' => str_repeat('m', 141),
            'colorAvatar' => 'fucsia',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nombre', 'mensajeEstado', 'colorAvatar'], 'errores');
    }

    public function test_el_nombre_no_puede_quedar_vacio(): void
    {
        $this->como($this->usuario())->putJson(self::RUTA_PERFIL, ['nombre' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nombre', 'errores');
    }

    public function test_acepta_el_limite_exacto_de_cada_campo(): void
    {
        $this->como($this->usuario())->putJson(self::RUTA_PERFIL, [
            'nombre' => str_repeat('n', 80),
            'mensajeEstado' => str_repeat('m', 140),
        ])->assertOk();
    }

    // ---- Foto ----

    public function test_sube_la_foto_y_guarda_su_direccion(): void
    {
        $usuario = $this->usuario();

        $respuesta = $this->subir($usuario, $this->imagen('mi-selfie.png'))->assertOk();

        $url = $respuesta->json('fotoUrl');
        $this->assertMatchesRegularExpression('#^/storage/fotos/[A-Za-z0-9]{40}\.png$#', $url);
        $this->assertSame($url, $usuario->refresh()->foto_url);
        Storage::disk('public')->assertExists(self::CARPETA_FOTOS.basename($url));
    }

    public function test_el_archivo_no_se_guarda_con_el_nombre_que_manda_el_navegador(): void
    {
        $this->subir($this->usuario(), $this->imagen('../../evil.php.png'))->assertOk();

        $this->assertCount(1, Storage::disk('public')->allFiles());
        $this->assertStringNotContainsString('evil', Storage::disk('public')->allFiles()[0]);
    }

    public function test_la_extension_sale_del_contenido_y_no_del_nombre(): void
    {
        $respuesta = $this->subir($this->usuario(), $this->archivo(base64_decode(self::IMAGENES['png']), 'engano.jpg'))->assertOk();

        $this->assertStringEndsWith('.png', $respuesta->json('fotoUrl'));
    }

    public function test_acepta_jpg_png_y_webp(): void
    {
        foreach (['a.jpg', 'a.png', 'a.webp'] as $nombre) {
            $this->subir($this->usuario(['email' => $nombre.'@parley.test', 'nombre_usuario' => 'u'.Str::random(8)]), $this->imagen($nombre))
                ->assertOk();
        }

        $this->assertCount(3, Storage::disk('public')->allFiles());
    }

    public function test_al_cambiar_la_foto_borra_la_anterior(): void
    {
        $usuario = $this->usuario();
        $this->subir($usuario, $this->imagen('uno.png'));
        $primera = basename($usuario->refresh()->foto_url);

        $this->subir($usuario, $this->imagen('dos.png'))->assertOk();

        Storage::disk('public')->assertMissing(self::CARPETA_FOTOS.$primera);
        Storage::disk('public')->assertExists(self::CARPETA_FOTOS.basename($usuario->refresh()->foto_url));
        $this->assertCount(1, Storage::disk('public')->allFiles());
    }

    public function test_la_foto_de_google_no_se_borra_porque_no_es_un_archivo_nuestro(): void
    {
        $usuario = $this->usuario(['foto_url' => 'https://lh3.googleusercontent.com/a/ana']);
        Storage::disk('public')->put('fotos/ajena.png', 'otra persona');

        $this->subir($usuario, $this->imagen('uno.png'))->assertOk();

        Storage::disk('public')->assertExists('fotos/ajena.png');
        $this->assertStringStartsWith('/storage/fotos/', $usuario->refresh()->foto_url);
    }

    public function test_no_borra_fuera_de_la_carpeta_de_fotos(): void
    {
        $usuario = $this->usuario(['foto_url' => '/storage/fotos/../secreto.txt']);
        Storage::disk('public')->put('secreto.txt', 'no tocar');

        $this->subir($usuario, $this->imagen('uno.png'))->assertOk();

        Storage::disk('public')->assertExists('secreto.txt');
    }

    public function test_acepta_una_foto_de_exactamente_2_mb(): void
    {
        $this->subir($this->usuario(), $this->imagen('a.png', 2048))->assertOk();
    }

    public function test_rechaza_una_foto_de_mas_de_2_mb(): void
    {
        $usuario = $this->usuario();

        $this->subir($usuario, $this->imagen('a.png', 2049))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['foto' => 'La foto pesa más de 2 MB.'], 'errores');

        $this->assertNull($usuario->refresh()->foto_url);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_rechaza_lo_que_no_es_una_imagen(): void
    {
        foreach ([
            $this->archivo('%PDF-1.4 apuntes', 'apuntes.pdf'),
            $this->archivo("MZ\x90\x00 programa", 'virus.exe'),
            // Dice ser .jpg pero por dentro es texto
            $this->archivo('esto no es una imagen', 'falsa.jpg'),
            $this->archivo('<?php echo "hola";', 'foto.png'),
            // El SVG puede llevar scripts: no se acepta
            $this->archivo('<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>', 'dibujo.svg'),
        ] as $archivo) {
            $this->subir($this->usuario(['email' => Str::random(6).'@parley.test', 'nombre_usuario' => 'u'.Str::random(8)]), $archivo)
                ->assertUnprocessable()
                ->assertJsonValidationErrors('foto', 'errores');
        }

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_rechaza_un_gif(): void
    {
        $this->subir($this->usuario(), $this->imagen('a.gif'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['foto' => 'Usa una foto JPG, PNG o WebP.'], 'errores');
    }

    public function test_pide_la_foto(): void
    {
        $this->como($this->usuario())->postJson(self::RUTA_FOTO, [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['foto' => 'Elige una foto.'], 'errores');
    }

    public function test_un_texto_en_lugar_del_archivo_no_vale(): void
    {
        $this->como($this->usuario())->postJson(self::RUTA_FOTO, ['foto' => 'https://malo.test/x.png'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('foto', 'errores');
    }
}
