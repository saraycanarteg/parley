<?php

namespace App\Providers;

use App\Contracts\AdministracionCuentas;
use App\Contracts\Autenticador;
use App\Contracts\Bandeja;
use App\Contracts\BandejaRepositorio;
use App\Contracts\BitacoraAccesos;
use App\Contracts\BuscadorRepositorio;
use App\Contracts\CerradorConexiones;
use App\Contracts\ConsultaBitacora;
use App\Contracts\ConsultaPresencia;
use App\Contracts\ConversacionRepositorio;
use App\Contracts\ConversacionService;
use App\Contracts\CuentaRepositorio;
use App\Contracts\CursoresRepositorio;
use App\Contracts\DirectorioUsuarios;
use App\Contracts\EmisorTokens;
use App\Contracts\EventoSistemaRepositorio;
use App\Contracts\FuentePresencia;
use App\Contracts\GestorPerfil;
use App\Contracts\IntentosLoginRepositorio;
use App\Contracts\LimitadorLogin;
use App\Contracts\MarcadorEstados;
use App\Contracts\MensajeRepositorio;
use App\Contracts\Mensajeria;
use App\Contracts\PendientesRepositorio;
use App\Contracts\ProveedorGoogle;
use App\Contracts\RefreshTokenRepositorio;
use App\Contracts\RegistroEventos;
use App\Contracts\SesionWsRepositorio;
use App\Contracts\Sincronizador;
use App\Contracts\SincronizadorPresencia;
use App\Contracts\UsuarioRepositorio;
use App\Contracts\VerificadorSalud;
use App\Contracts\VigilanteTokens;
use App\Repositories\BandejaRepositorioEloquent;
use App\Repositories\BitacoraAccesosEloquent;
use App\Repositories\BuscadorRepositorioPostgres;
use App\Repositories\ConversacionRepositorioEloquent;
use App\Repositories\CuentaRepositorioEloquent;
use App\Repositories\CursoresRepositorioEloquent;
use App\Repositories\EventoSistemaRepositorioEloquent;
use App\Repositories\IntentosLoginRepositorioEloquent;
use App\Repositories\MensajeRepositorioEloquent;
use App\Repositories\PendientesRepositorioEloquent;
use App\Repositories\RefreshTokenRepositorioEloquent;
use App\Repositories\SesionWsRepositorioEloquent;
use App\Repositories\UsuarioRepositorioEloquent;
use App\Services\AdministracionService;
use App\Services\AuthService;
use App\Services\BandejaService;
use App\Services\BitacoraService;
use App\Services\BloqueoLoginService;
use App\Services\ConexionesReverb;
use App\Services\ConversacionesService;
use App\Services\EstadosService;
use App\Services\Google\GoogleSocialite;
use App\Services\GuardJwt;
use App\Services\JwtService;
use App\Services\MensajeService;
use App\Services\PerfilService;
use App\Services\PresenciaReverb;
use App\Services\PresenciaService;
use App\Services\RegistroEventosService;
use App\Services\SaludService;
use App\Services\SincronizacionService;
use App\Services\UsuarioService;
use App\Services\VigilanciaTokensService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Interfaz => implementación. Cada uno agrega sus líneas solo en su bloque
     * para no chocar con los demás al fusionar.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        // Saray: base y mensajes
        Bandeja::class => BandejaService::class,
        BandejaRepositorio::class => BandejaRepositorioEloquent::class,
        BuscadorRepositorio::class => BuscadorRepositorioPostgres::class,
        Mensajeria::class => MensajeService::class,
        MensajeRepositorio::class => MensajeRepositorioEloquent::class,
        VerificadorSalud::class => SaludService::class,

        // Dome: identidad y cuentas
        Autenticador::class => AuthService::class,
        BitacoraAccesos::class => BitacoraAccesosEloquent::class,
        DirectorioUsuarios::class => UsuarioService::class,
        EmisorTokens::class => JwtService::class,
        GestorPerfil::class => PerfilService::class,
        IntentosLoginRepositorio::class => IntentosLoginRepositorioEloquent::class,
        LimitadorLogin::class => BloqueoLoginService::class,
        ProveedorGoogle::class => GoogleSocialite::class,
        RefreshTokenRepositorio::class => RefreshTokenRepositorioEloquent::class,
        UsuarioRepositorio::class => UsuarioRepositorioEloquent::class,

        // Danny: conversaciones, acceso y bitácora
        AdministracionCuentas::class => AdministracionService::class,
        ConsultaBitacora::class => BitacoraService::class,
        ConversacionRepositorio::class => ConversacionRepositorioEloquent::class,
        ConversacionService::class => ConversacionesService::class,
        CuentaRepositorio::class => CuentaRepositorioEloquent::class,
        EventoSistemaRepositorio::class => EventoSistemaRepositorioEloquent::class,
        RegistroEventos::class => RegistroEventosService::class,

        // Jeancarlo: tiempo real, presencia y estados
        CerradorConexiones::class => ConexionesReverb::class,
        ConsultaPresencia::class => PresenciaService::class,
        CursoresRepositorio::class => CursoresRepositorioEloquent::class,
        FuentePresencia::class => PresenciaReverb::class,
        MarcadorEstados::class => EstadosService::class,
        PendientesRepositorio::class => PendientesRepositorioEloquent::class,
        SesionWsRepositorio::class => SesionWsRepositorioEloquent::class,
        Sincronizador::class => SincronizacionService::class,
        SincronizadorPresencia::class => PresenciaService::class,
        VigilanteTokens::class => VigilanciaTokensService::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Dome: guard "jwt" declarado en config/auth.php
        Auth::viaRequest('jwt', fn (Request $request) => $this->app->make(GuardJwt::class)($request));

        // Saray: 20 mensajes por segundo por conexión WebSocket (X-Socket-ID), como el límite de Reverb.
        // Va junto al id del usuario, para que nadie gaste el cupo de otro mandando su socket.
        // Al pasarse responde 429.
        RateLimiter::for('mensajes', fn (Request $request) => Limit::perSecond(20)->by(
            $request->user()?->id.'|'.$request->header('X-Socket-ID', ''),
        ));
    }
}
