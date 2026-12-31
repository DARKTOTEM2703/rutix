<?php

namespace App\Services;

use App\Models\Empresa;
use Illuminate\Cache\RateLimiter;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Storage;

/**
 * Apunta la petición a una empresa: base de datos, sesiones, caché, límites, archivos y enlaces.
 * `salir` devuelve todo a como estaba, para que nada pase a la siguiente petición.
 */
class ContextoEmpresa
{
    private const CONEXION = 'empresa';

    /** Lo que se cambia al entrar. */
    private const CLAVES = [
        'database.default', 'database.connections.empresa', 'session.driver', 'session.connection', 'session.domain',
        'cache.default', 'queue.default', 'filesystems.disks.local.root', 'app.frontend_url', 'asistente.almacen_global', 'envios.almacen_global',
        'app.name', 'mail.from.name', 'mail.reply_to', 'envios.tarifas', 'envios.prefijo_rastreo',
        'services.google.client_id', 'services.google.redirect', 'services.stripe.secret', 'services.stripe.webhook_secret',
    ];

    /** @var array<string, mixed> */
    private array $anterior = [];

    private ?Empresa $actual = null;

    public function __construct(private readonly EmpresaService $empresas) {}

    /** La empresa de la petición en curso; null en la instalación de una sola empresa. */
    public function actual(): ?Empresa
    {
        return $this->actual;
    }

    /** La empresa activa del subdominio, o null si no existe. */
    public function buscar(string $slug): ?Empresa
    {
        return Empresa::on(config('empresas.conexion_app'))->where('slug', $slug)->where('activa', true)->first();
    }

    public function entrar(Empresa $empresa): void
    {
        foreach (self::CLAVES as $clave) {
            $this->anterior[$clave] = config($clave);
        }

        $url = (array) parse_url((string) config('app.frontend_url'));
        $frontend = ($url['scheme'] ?? 'https').'://'.$empresa->slug.'.'.config('empresas.dominio').(isset($url['port']) ? ":{$url['port']}" : '');

        config([
            'database.connections.'.self::CONEXION => $this->empresas->conexionDe($empresa),
            'database.default' => self::CONEXION,
            // En base de datos y sin dominio de cookie: una sesión solo vale en la empresa donde se creó.
            'session.driver' => 'database',
            'session.connection' => null,
            'session.domain' => null,
            'cache.default' => 'database',
            // No hay un proceso de cola por empresa: los correos salen en la petición.
            'queue.default' => 'inmediata',
            'filesystems.disks.local.root' => storage_path("app/private/empresas/{$empresa->slug}"),
            'app.frontend_url' => $frontend,
            // El tope de gasto del asistente es de todas las empresas juntas.
            'asistente.almacen_global' => 'central',
            // La cuota de geocodificación también es de todas.
            'envios.almacen_global' => 'central',
            // Pendientes: Google no admite comodines de retorno y cada empresa cobrará con su Stripe.
            // Con su nombre salen los correos y el asistente; las respuestas llegan a su correo.
            'app.name' => $empresa->nombre,
            'mail.from.name' => $empresa->nombre,
            'mail.reply_to' => $empresa->correo ? ['address' => $empresa->correo, 'name' => $empresa->nombre] : null,
            'envios.tarifas' => [...config('envios.tarifas'), ...($empresa->tarifas ?? [])],
            'envios.prefijo_rastreo' => strtoupper(substr(str_replace('_', '', $empresa->slug), 0, 7)),
            'services.google.client_id' => null,
            'services.google.redirect' => "{$frontend}/api/auth/google/callback",
            'services.stripe.secret' => null,
            'services.stripe.webhook_secret' => null,
        ]);
        $this->actual = $empresa;
        $this->reiniciar();
    }

    public function salir(): void
    {
        if ($this->anterior === []) {
            return;
        }
        config($this->anterior);
        $this->anterior = [];
        $this->actual = null;
        $this->reiniciar();
    }

    /** Descarta lo que Laravel ya había construido con la configuración anterior. */
    private function reiniciar(): void
    {
        DB::purge(self::CONEXION);
        Storage::forgetDisk('local');
        app('mail.manager')->forgetMailers();
        app()->forgetInstance('mailer');
        app('cache')->forgetDriver(['database', 'central']);
        app()->forgetInstance('cache.store');
        app()->forgetInstance('session');
        app()->forgetInstance('session.store');
        app()->forgetInstance('auth.password');
        // Laravel guarda el middleware de sesión y los guardias con la conexión con la que nacieron.
        app()->forgetInstance(StartSession::class);
        app()->forgetInstance('auth.driver');
        app('auth')->forgetGuards();
        app()->forgetInstance(RateLimiter::class);
        Facade::clearResolvedInstances();
        Limitadores::registrar();
    }
}
