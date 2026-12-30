<?php

namespace Tests\Postgres;

use App\Integrations\CalculadorDistancia;
use App\Models\Empresa;
use App\Services\ContextoEmpresa;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Testing\TestResponse;

class AislamientoWebTest extends TestCase
{
    use ConEmpresas {
        tearDown as borrarEmpresas;
    }

    protected function tearDown(): void
    {
        foreach ($this->slugs as $slug) {
            File::deleteDirectory(storage_path("app/private/empresas/{$slug}"));
        }
        $this->borrarEmpresas();
    }

    /** @return array{Empresa, Empresa} */
    private function dos(): array
    {
        config(['empresas.dominio' => 'rutix.test', 'app.frontend_url' => 'http://localhost:3000', 'services.google.client_id' => 'x', 'services.stripe.secret' => 'sk_test_x']);

        return [$this->crear('acme'), $this->crear('beta')];
    }

    /**
     * Una petición como la reenvía Next.js, con la cookie que se indique y nada de la anterior.
     *
     * @param  array<string, mixed>  $datos
     * @param  array<string, string>  $cookies
     */
    private function en(Empresa|string $destino, string $metodo, string $ruta, array $datos = [], array $cookies = []): TestResponse
    {
        app('auth')->forgetGuards();
        $host = $destino instanceof Empresa ? "{$destino->slug}.rutix.test" : $destino;
        $this->defaultCookies = [];
        $this->unencryptedCookies = [];

        return $this->withCredentials()->withUnencryptedCookies($cookies)
            ->json($metodo, $ruta, $datos, ['X-Forwarded-Host' => $host]);
    }

    /** @return array<string, string> */
    private function alta(Empresa $e, string $nombre): array
    {
        $r = $this->en($e, 'POST', '/api/registro', ['tipo' => 'cliente', 'name' => $nombre, 'email' => 'ana@example.com', 'password' => 'claveSegura123', 'password_confirmation' => 'claveSegura123'])->assertCreated();
        $cookie = $r->getCookie(config('session.cookie'), false);
        $this->assertNotNull($cookie);
        $this->assertNull($cookie->getDomain());

        return [$cookie->getName() => (string) $cookie->getValue()];
    }

    public function test_cada_subdominio_tiene_sus_cuentas_y_su_sesion(): void
    {
        [$a, $b] = $this->dos();
        $sa = $this->alta($a, 'Ana de Acme');
        $sb = $this->alta($b, 'Ana de Beta');

        $this->en($a, 'GET', '/api/sesion', [], $sa)->assertJsonPath('usuario.nombre', 'Ana de Acme')->assertJsonPath('google', false);
        $this->en($b, 'GET', '/api/sesion', [], $sb)->assertJsonPath('usuario.nombre', 'Ana de Beta');
        // La cookie de una empresa no sirve en la otra ni en la instalación central.
        $this->en($b, 'GET', '/api/sesion', [], $sa)->assertJsonPath('usuario', null);
        $this->en($b, 'GET', '/api/envios', [], $sa)->assertUnauthorized();
        $this->en($b, 'GET', '/api/sesion', [], $sa)->assertJsonPath('usuario', null);

        $this->assertSame(1, DB::connection($a->slug)->table('users')->count());
        $this->assertSame(1, DB::connection($b->slug)->table('sessions')->whereNotNull('user_id')->count());
        $this->assertSame('pgsql', config('database.default'));
        $this->assertSame('http://localhost:3000', config('app.frontend_url'));
    }

    public function test_los_archivos_y_los_limites_no_se_comparten(): void
    {
        [$a, $b] = $this->dos();
        $sa = $this->alta($a, 'Ana');
        $sb = $this->alta($b, 'Ana');
        foreach ([$a, $b] as $e) {
            DB::connection($e->slug)->table('users')->update(['email_verified_at' => now()]);
        }

        $this->app->instance(CalculadorDistancia::class, new class implements CalculadorDistancia
        {
            public function kilometros(string $origen, string $destino): ?float
            {
                return 10.0;
            }
        });
        $envio = ['contacto_nombre' => 'Ana', 'contacto_email' => 'r@example.com', 'contacto_telefono' => '9991234567', 'origen' => 'Calle 1 número 2, Mérida', 'destino' => 'Calle 3 número 4, Cancún', 'descripcion' => 'Libros', 'tipo_paquete' => 'documento', 'peso_kg' => 1, 'valor_declarado' => 0];
        app('auth')->forgetGuards();
        $this->defaultCookies = [];
        $this->unencryptedCookies = $sa;
        $numero = $this->withCredentials()->post('/api/envios', [...$envio, 'imagen' => UploadedFile::fake()->image('a.png')], ['X-Forwarded-Host' => "{$a->slug}.rutix.test", 'Accept' => 'application/json'])->assertCreated()->json('data.numero');

        $this->assertCount(1, File::allFiles(storage_path("app/private/empresas/{$a->slug}")));
        $this->assertDirectoryDoesNotExist(storage_path("app/private/empresas/{$b->slug}"));
        $this->en($b, 'GET', "/api/envios/{$numero}", [], $sb)->assertNotFound();
        $this->en($b, 'GET', "/api/rastreo/{$numero}")->assertNotFound();
        $this->en($a, 'GET', "/api/rastreo/{$numero}")->assertOk();

        // Agotar los intentos en una no bloquea la misma cuenta en la otra.
        for ($i = 0; $i < 5; $i++) {
            $this->en($a, 'POST', '/api/sesion', ['email' => 'ana@example.com', 'password' => 'mala']);
        }
        $this->en($a, 'POST', '/api/sesion', ['email' => 'ana@example.com', 'password' => 'claveSegura123'])->assertStatus(429);
        $this->en($b, 'POST', '/api/sesion', ['email' => 'ana@example.com', 'password' => 'claveSegura123'])->assertOk();
    }

    public function test_empresas_desconocidas_o_inactivas_y_proxies_ajenos(): void
    {
        [$a] = $this->dos();
        $this->en('nadie.rutix.test', 'GET', '/api/sesion')->assertNotFound();
        $a->update(['activa' => false]);
        $this->en($a, 'GET', '/api/sesion')->assertNotFound();
        $a->update(['activa' => true]);
        $sa = $this->alta($a, 'Ana');
        // Desde una dirección que no es el proxy, la cabecera se ignora.
        app('auth')->forgetGuards();
        $this->defaultCookies = [];
        $this->unencryptedCookies = [];
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->getJson('/api/sesion', ['X-Forwarded-Host' => 'nadie.rutix.test'])->assertOk();
        $this->assertNotEmpty($sa);
    }

    public function test_nombra_administrador_solo_en_su_empresa(): void
    {
        [$a, $b] = $this->dos();
        $this->alta($a, 'Ana');
        $this->alta($b, 'Ana');
        $this->assertSame(0, Artisan::call('usuario:administrador', ['correo' => 'ANA@example.com', '--empresa' => $a->slug]));
        $this->assertSame(1, DB::connection($a->slug)->table('users')->value('rol_id'));
        $this->assertSame(2, DB::connection($b->slug)->table('users')->value('rol_id'));
        $this->assertSame(1, Artisan::call('usuario:administrador', ['correo' => 'nadie@example.com', '--empresa' => $a->slug]));
        $this->assertSame('pgsql', config('database.default'));
    }

    public function test_cada_empresa_tiene_su_nombre_logo_tarifas_y_correo(): void
    {
        [$a, $b] = $this->dos();
        $sa = $this->alta($a, 'Ana');
        $sb = $this->alta($b, 'Ana');
        DB::connection($a->slug)->table('users')->update(['rol_id' => 1, 'email_verified_at' => now()]);
        DB::connection($b->slug)->table('users')->update(['email_verified_at' => now()]);
        $datos = ['nombre' => 'Paquetería Acme', 'correo' => 'hola@acme.test', 'tarifas' => ['base' => 100, 'por_km' => 1, 'por_kg' => 0, 'seguro' => 10, 'urgente' => 50,
            'factores' => ['documento' => 1, 'paquete_pequeno' => 1, 'paquete_mediano' => 1, 'paquete_grande' => 1, 'carga_voluminosa' => 1]]];

        // Solo su administrador; un cliente de otra empresa no puede.
        $this->en($b, 'POST', '/api/empresa', $datos, $sb)->assertForbidden();
        $this->en($b, 'GET', '/api/empresa', [], $sa)->assertUnauthorized();
        app('auth')->forgetGuards();
        $this->defaultCookies = [];
        $this->unencryptedCookies = $sa;
        $this->withCredentials()->post('/api/empresa', [...$datos, 'logo' => UploadedFile::fake()->image('logo.png')], ['X-Forwarded-Host' => "{$a->slug}.rutix.test", 'Accept' => 'application/json'])->assertNoContent();
        $this->en($a, 'POST', '/api/empresa', [...$datos, 'tarifas' => [...$datos['tarifas'], 'base' => -1, 'extra' => 1]], $sa)->assertStatus(422);

        $marca = $this->en($a, 'GET', '/api/sesion')->assertJsonPath('marca.nombre', 'Paquetería Acme')->assertJsonPath('marca.seguro', 10)->assertJsonPath('marca.urgente', 50)->json('marca.logo');
        $this->assertStringStartsWith('/api/marca/logo?v=', $marca);
        $this->en($a, 'GET', '/api/marca/logo')->assertOk();
        $this->en($b, 'GET', '/api/marca/logo')->assertNotFound();
        $this->en($b, 'GET', '/api/sesion')->assertJsonPath('marca.nombre', 'Beta')->assertJsonPath('marca.logo', null)->assertJsonPath('marca.seguro', 5);

        $this->app->instance(CalculadorDistancia::class, new class implements CalculadorDistancia
        {
            public function kilometros(string $origen, string $destino): ?float
            {
                return 10.0;
            }
        });
        $envio = ['contacto_nombre' => 'Ana', 'contacto_email' => 'r@example.com', 'contacto_telefono' => '9991234567', 'origen' => 'Calle 1 número 2, Mérida', 'destino' => 'Calle 3 número 4, Cancún', 'descripcion' => 'Libros', 'tipo_paquete' => 'documento', 'peso_kg' => 2, 'valor_declarado' => 0];
        $this->en($a, 'POST', '/api/envios/cotizar', $envio, $sa)->assertJsonPath('costo_centavos', 11000);
        $this->en($b, 'POST', '/api/envios/cotizar', $envio, $sb)->assertJsonPath('costo_centavos', 16000);

        $contexto = app(ContextoEmpresa::class);
        $contexto->entrar($contexto->buscar($a->slug));
        $this->assertSame(['Paquetería Acme', 'hola@acme.test'], [config('mail.from.name'), config('mail.reply_to.address')]);
        $contexto->salir();
        $this->assertNull(config('mail.reply_to'));
        $this->assertSame('pgsql', config('database.default'));
    }

    public function test_sin_subdominio_no_hay_ajustes_de_empresa(): void
    {
        config(['empresas.dominio' => 'rutix.test']);
        $this->getJson('/api/marca/logo')->assertNotFound();
        $this->getJson('/api/sesion')->assertJsonPath('marca.configurable', false);
    }
}
