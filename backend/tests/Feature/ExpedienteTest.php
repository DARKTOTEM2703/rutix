<?php

namespace Tests\Feature;

use App\Enums\EstadoCuenta;
use App\Enums\Rol;
use App\Models\Envio;
use App\Models\Expediente;
use App\Models\User;
use App\Notifications\ExpedienteDevuelto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ExpedienteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Notification::fake();
    }

    private function pendiente(): User
    {
        $u = $this->usuario(Rol::Repartidor);
        $u->repartidor->forceFill(['estado' => EstadoCuenta::Pendiente])->save();

        return $u;
    }

    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private function datos(array $cambios = []): array
    {
        return [
            'fecha_nacimiento' => now()->subYears(30)->toDateString(), 'tipo_licencia' => 'E', 'num_licencia' => 'LIC-12345',
            'licencia_vence' => now()->addYear()->toDateString(), 'anos_experiencia' => 5, 'tipo_vehiculo' => 'torton', 'placa' => 'ABC-123',
            'capacidad_toneladas' => 14, 'certificacion_medica' => '1', 'consentimiento' => '1',
            'foto' => UploadedFile::fake()->image('a.jpg'), 'identificacion' => UploadedFile::fake()->image('b.jpg'), 'licencia' => UploadedFile::fake()->image('c.png'),
            ...$cambios,
        ];
    }

    private function enviar(User $u, array $cambios = []): TestResponse
    {
        return $this->actingAs($u->fresh())->post('/api/expediente', $this->datos($cambios), ['Accept' => 'application/json']);
    }

    public function test_envia_devuelve_corrige_y_aprueba(): void
    {
        $u = $this->pendiente();
        $admin = $this->usuario(Rol::Administrador);
        $this->enviar($u, ['estado' => 'activo', 'revisado_por' => $u->id])->assertCreated();
        $this->actingAs($u->fresh())->getJson('/api/expediente')->assertOk()->assertJsonPath('expediente.num_licencia', 'LIC-12345')->assertJsonPath('usuario.estado', 'pendiente')->assertJsonPath('usuario.vehiculo', 'Camión Torton');
        $this->assertStringNotContainsString('LIC-12345', DB::table('expedientes')->value('num_licencia'));
        $this->assertNull(Expediente::query()->sole()->revisado_por);
        $vieja = Expediente::query()->sole()->foto;

        $this->actingAs($admin)->postJson("/api/usuarios/{$u->id}/expediente/devolver", ['motivo' => 'La foto no se ve'])->assertNoContent();
        Notification::assertSentTo($u, ExpedienteDevuelto::class);
        $this->postJson("/api/usuarios/{$u->id}/estado", ['estado' => 'activo'])->assertStatus(422);

        // Solo vuelve a subir la foto; el resto se conserva y la anterior se borra.
        $this->enviar($u, ['identificacion' => null, 'licencia' => null])->assertCreated();
        Storage::disk('local')->assertMissing($vieja);
        $this->assertCount(3, Storage::disk('local')->allFiles('expedientes'));

        $this->actingAs($admin)->postJson("/api/usuarios/{$u->id}/estado", ['estado' => 'activo'])->assertStatus(422);
        $this->postJson("/api/usuarios/{$u->id}/estado", ['estado' => 'activo', 'expediente' => now()->subHour()->toIso8601String()])->assertStatus(422);
        $revisado = $this->getJson("/api/usuarios/{$u->id}/expediente")->json('expediente.enviado_en');
        $this->postJson("/api/usuarios/{$u->id}/estado", ['estado' => 'activo', 'expediente' => $revisado])->assertNoContent();
        $this->assertTrue($u->fresh()->esRepartidorActivo());
        $this->assertSame($admin->id, Expediente::query()->sole()->revisado_por);
        $this->enviar($u)->assertStatus(422);
        $this->assertCount(3, Storage::disk('local')->allFiles('expedientes'));
    }

    public function test_aplica_los_requisitos_segun_el_vehiculo(): void
    {
        $u = $this->pendiente();
        $joven = ['fecha_nacimiento' => now()->subYears(19)->toDateString(), 'tipo_licencia' => 'A', 'anos_experiencia' => 0];
        $this->enviar($u, $joven)->assertJsonValidationErrors(['fecha_nacimiento', 'tipo_licencia', 'anos_experiencia']);
        $this->enviar($u, ['licencia_vence' => now()->subDay()->toDateString(), 'consentimiento' => null, 'foto' => null])->assertJsonValidationErrors(['licencia_vence', 'consentimiento', 'foto']);
        $this->enviar($u, ['foto' => UploadedFile::fake()->create('a.php', 5, 'text/x-php')])->assertJsonValidationErrors('foto');
        $this->assertSame([], Storage::disk('local')->allFiles('expedientes'));
        $this->enviar($u, [...$joven, 'tipo_vehiculo' => 'moto'])->assertCreated();
    }

    public function test_solo_el_dueno_y_quien_aprueba_ven_los_documentos(): void
    {
        $u = $this->pendiente();
        $this->enviar($u)->assertCreated();
        $doc = "/api/usuarios/{$u->id}/documentos/identificacion";
        $this->assertStringContainsString('no-store', (string) $this->get($doc)->assertOk()->headers->get('Cache-Control'));
        $this->getJson("/api/usuarios/{$u->id}/documentos/num_licencia")->assertNotFound();
        $this->getJson("/api/usuarios/{$u->id}/expediente")->assertForbidden();
        $this->actingAs($this->usuario(Rol::Administrador))->get($doc)->assertOk();
        foreach ([$this->usuario(), $this->usuario(Rol::Repartidor), $this->usuario(Rol::Soporte)] as $otro) {
            $this->actingAs($otro)->getJson($doc)->assertForbidden();
            $this->getJson("/api/usuarios/{$u->id}/expediente")->assertForbidden();
            $this->postJson("/api/usuarios/{$u->id}/expediente/devolver", ['motivo' => 'x'])->assertForbidden();
        }
        $this->actingAs($this->usuario())->postJson('/api/expediente', [])->assertForbidden();
    }

    public function test_con_la_licencia_vencida_no_se_aprueba_ni_se_asigna(): void
    {
        $u = $this->pendiente();
        $admin = $this->usuario(Rol::Administrador);
        $this->enviar($u)->assertCreated();
        $this->travel(13)->months();
        $this->actingAs($admin)->postJson("/api/usuarios/{$u->id}/estado", ['estado' => 'activo'])->assertStatus(422);
        $u->repartidor->forceFill(['estado' => EstadoCuenta::Activo])->save();
        $e = Envio::factory()->create();
        $this->postJson("/api/envios/{$e->numero_rastreo}/repartidor", ['repartidor_id' => $u->id])->assertStatus(422);
    }

    public function test_sin_aprobacion_vigente_deja_de_ver_los_envios_asignados(): void
    {
        $r = $this->usuario(Rol::Repartidor);
        $e = Envio::factory()->create();
        $e->forceFill(['repartidor_id' => $r->id])->save();
        $this->actingAs($r)->getJson("/api/envios/{$e->numero_rastreo}")->assertOk();
        $this->assertCount(1, $this->getJson('/api/envios')->json('data'));

        $r->repartidor->forceFill(['estado' => EstadoCuenta::Pendiente])->save();
        $this->actingAs($r->fresh())->getJson("/api/envios/{$e->numero_rastreo}")->assertForbidden();
        $this->getJson("/api/envios/{$e->numero_rastreo}/imagen")->assertForbidden();
        $this->assertCount(0, $this->getJson('/api/envios')->json('data'));
    }
}
