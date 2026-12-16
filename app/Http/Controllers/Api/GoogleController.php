<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Autenticador;
use App\Contracts\ProveedorGoogle;
use App\Exceptions\Auth\CredencialesInvalidas;
use App\Exceptions\Auth\CuentaSuspendida;
use App\Http\Controllers\Controller;
use App\Http\Resources\UsuarioResource;
use App\Services\AutenticacionGoogle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Inicio de sesión con Google. Son dos redirecciones del navegador, no llamadas de la API:
 * /redirect lo manda a Google y /callback lo trae de vuelta a la página de retorno con la sesión.
 */
class GoogleController extends Controller
{
    private const COOKIE_ESTADO = 'parley_google_estado';

    private const RUTA_COOKIE = '/api/auth/google';

    public function __construct(
        private readonly Autenticador $autenticador,
        private readonly ProveedorGoogle $google,
    ) {}

    public function redirect(Request $request): RedirectResponse
    {
        // El estado va a Google y también a una cookie: al volver tienen que coincidir. Así nadie puede
        // hacerte entrar a la cuenta de otro con un enlace armado (CSRF del inicio de sesión).
        $estado = Str::random(40);

        return redirect()->away($this->google->urlDeAutorizacion($estado))
            ->withCookie(new Cookie(self::COOKIE_ESTADO, $estado, now()->addMinutes(10), self::RUTA_COOKIE, null, $request->isSecure(), true, false, Cookie::SAMESITE_LAX));
    }

    public function callback(Request $request, AutenticacionGoogle $estrategia): RedirectResponse
    {
        try {
            $destino = $this->rechazo($request) ?? $this->entrar($request, $estrategia);
        } catch (CuentaSuspendida) {
            $destino = $this->urlLogin('google-suspendida');
        } catch (CredencialesInvalidas) {
            $destino = $this->urlLogin('google-error');
        }

        return $this->sinEstado(redirect($destino));
    }

    /** A dónde mandar si Google devolvió un error o el estado no coincide con la cookie; null si se puede seguir. */
    private function rechazo(Request $request): ?string
    {
        if ($request->filled('error')) {
            return $this->urlLogin('google-cancelado');
        }

        $esperado = (string) $request->cookie(self::COOKIE_ESTADO);
        $valido = $esperado !== ''
            && hash_equals($esperado, (string) $request->query('state'))
            && $request->filled('code');

        return $valido ? null : $this->urlLogin('google-error');
    }

    /** Inicia la sesión con el código de Google y devuelve la página de retorno con los tokens. */
    private function entrar(Request $request, AutenticacionGoogle $estrategia): string
    {
        $sesion = $this->autenticador->iniciarSesion($estrategia, ['codigo' => (string) $request->query('code')], $request->ip(), $request->userAgent());

        // Los tokens van en el fragmento (#): el navegador no lo envía a ningún servidor. La página de
        // retorno los guarda y lo borra de la barra de direcciones.
        $fragmento = http_build_query([
            'tokenAcceso' => $sesion['tokenAcceso'],
            'tokenRefresco' => $sesion['tokenRefresco'],
            'usuario' => json_encode(UsuarioResource::make($sesion['usuario'])->resolve($request)),
        ]);

        return '/auth/google/retorno#'.$fragmento;
    }

    private function urlLogin(string $aviso): string
    {
        return '/login?aviso='.$aviso;
    }

    /** El estado sirve una sola vez; y la respuesta con los tokens no se guarda en ninguna caché. */
    private function sinEstado(RedirectResponse $respuesta): RedirectResponse
    {
        return $respuesta
            ->withCookie(new Cookie(self::COOKIE_ESTADO, '', 1, self::RUTA_COOKIE))
            ->header('Cache-Control', 'no-store');
    }
}
