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
        $esperado = (string) $request->cookie(self::COOKIE_ESTADO);

        if ($request->filled('error')) {
            return $this->aLogin('google-cancelado');
        }

        if ($esperado === '' || ! hash_equals($esperado, (string) $request->query('state')) || ! $request->filled('code')) {
            return $this->aLogin('google-error');
        }

        try {
            $sesion = $this->autenticador->iniciarSesion($estrategia, ['codigo' => (string) $request->query('code')], $request->ip(), $request->userAgent());
        } catch (CuentaSuspendida) {
            return $this->aLogin('google-suspendida');
        } catch (CredencialesInvalidas) {
            return $this->aLogin('google-error');
        }

        // Los tokens van en el fragmento (#): el navegador no lo envía a ningún servidor. La página de
        // retorno los guarda y lo borra de la barra de direcciones.
        $fragmento = http_build_query([
            'tokenAcceso' => $sesion['tokenAcceso'],
            'tokenRefresco' => $sesion['tokenRefresco'],
            'usuario' => json_encode(UsuarioResource::make($sesion['usuario'])->resolve($request)),
        ]);

        return $this->sinEstado(redirect('/auth/google/retorno#'.$fragmento));
    }

    private function aLogin(string $aviso): RedirectResponse
    {
        return $this->sinEstado(redirect('/login?aviso='.$aviso));
    }

    /** El estado sirve una sola vez; y la respuesta con los tokens no se guarda en ninguna caché. */
    private function sinEstado(RedirectResponse $respuesta): RedirectResponse
    {
        return $respuesta
            ->withCookie(new Cookie(self::COOKIE_ESTADO, '', 1, self::RUTA_COOKIE))
            ->header('Cache-Control', 'no-store');
    }
}
