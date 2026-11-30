<?php

namespace Tests\Feature;

use App\Mail\ResumenDiarioMail;
use App\Models\Cliente;
use App\Models\Configuracion;
use App\Models\Contrato;
use App\Models\Provincia;
use App\Models\Reserva;
use App\Models\Rol;
use App\Models\SolicitudPortal;
use App\Models\Usuario;
use App\Models\Valla;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AvisosTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $ana;

    private Usuario $beto;

    private Usuario $admin;

    private Cliente $cliente;

    private Provincia $provincia;

    protected function setUp(): void
    {
        parent::setUp();

        $ejecutivo = Rol::create(['nombre' => 'Ejecutivo', 'descripcion' => 'Ejecutivo']);
        $adminRol = Rol::create(['nombre' => 'Administrador Sistema', 'descripcion' => 'Admin']);

        $this->ana = Usuario::create(['rol_id' => $ejecutivo->id, 'nombre' => 'Ana', 'correo' => 'ana@sigc.test', 'password' => 'secreto123', 'estado' => 'Activo']);
        $this->beto = Usuario::create(['rol_id' => $ejecutivo->id, 'nombre' => 'Beto', 'correo' => 'beto@sigc.test', 'password' => 'secreto123', 'estado' => 'Activo']);
        $this->admin = Usuario::create(['rol_id' => $adminRol->id, 'nombre' => 'Admin', 'correo' => 'admin@sigc.test', 'password' => 'secreto123', 'estado' => 'Activo']);

        $this->provincia = Provincia::create(['nombre' => 'San José']);
        $this->cliente = Cliente::create(['nombre' => 'María Fernández', 'telefono' => '8888', 'correo' => 'm@c.cr', 'estado' => 'Activo']);

        Configuracion::actual()->update(['dias_aviso_vencimiento' => 30, 'notificaciones_activas' => true]);
    }

    private function valla(string $codigo, string $estado): Valla
    {
        return Valla::create([
            'provincia_id' => $this->provincia->id, 'codigo' => $codigo, 'referencia' => 'Ref',
            'latitud' => 9.93, 'longitud' => -84.08, 'estado' => $estado,
        ]);
    }

    private function reserva(Valla $valla, Usuario $usuario, int $diasParaVencer): Reserva
    {
        return Reserva::create([
            'valla_id' => $valla->id, 'cliente_id' => $this->cliente->id, 'usuario_id' => $usuario->id,
            'fecha_reserva' => now()->toDateString(), 'fecha_vencimiento' => now()->addDays($diasParaVencer)->toDateString(), 'estado' => 'Activa',
        ]);
    }

    private function contrato(Valla $valla, Usuario $usuario, int $diasParaTerminar): Contrato
    {
        return Contrato::create([
            'valla_id' => $valla->id, 'cliente_id' => $this->cliente->id, 'usuario_id' => $usuario->id,
            'codigo' => 'CT-'.$valla->id, 'monto_usd' => 1200, 'plazo_meses' => 12,
            'fecha_inicio' => now()->subYear()->toDateString(), 'fecha_fin' => now()->addDays($diasParaTerminar)->toDateString(), 'estado' => 'Activo',
        ]);
    }

    public function test_cada_ejecutivo_ve_solo_sus_avisos_y_el_admin_ve_todo(): void
    {
        $this->reserva($this->valla('SJ-001', 'Reservada'), $this->ana, 1);
        $this->reserva($this->valla('SJ-002', 'Reservada'), $this->beto, 1);

        Sanctum::actingAs($this->ana);
        $this->getJson('/api/avisos')->assertOk()->assertJsonPath('total', 1)->assertJsonPath('items.0.tipo', 'reserva_por_vencer');

        Sanctum::actingAs($this->admin);
        $this->getJson('/api/avisos')->assertOk()->assertJsonPath('total', 2);
    }

    public function test_los_avisos_se_ordenan_por_urgencia_y_traen_acciones(): void
    {
        $this->contrato($this->valla('SJ-010', 'Alquilada'), $this->ana, 25);   // baja
        $this->contrato($this->valla('SJ-011', 'Alquilada'), $this->ana, 3);    // alta
        $reserva = $this->reserva($this->valla('SJ-012', 'Reservada'), $this->ana, 0); // alta (vence hoy)
        $this->reserva($this->valla('SJ-013', 'Reservada'), $this->ana, 2);     // media

        Sanctum::actingAs($this->ana);

        $items = $this->getJson('/api/avisos')->assertOk()->json('items');

        $this->assertSame(['alta', 'alta', 'media', 'baja'], array_column($items, 'urgencia'));
        // Dentro de la misma urgencia sale primero lo que vence antes (la reserva de hoy)
        $this->assertSame('reserva_por_vencer', $items[0]['tipo']);
        $this->assertSame('contrato_por_vencer', $items[1]['tipo']);

        $liberar = collect($items[0]['acciones'])->firstWhere('tipo', 'liberar');
        $this->assertSame($reserva->id, $liberar['reserva_id']);
        $this->assertStringContainsString("convertir={$reserva->id}", $items[0]['url']);
    }

    public function test_marcar_como_leido_baja_el_contador_y_el_aviso_se_va_cuando_se_resuelve(): void
    {
        $reserva = $this->reserva($this->valla('SJ-001', 'Reservada'), $this->ana, 1);
        $this->contrato($this->valla('SJ-002', 'Alquilada'), $this->ana, 5);

        Sanctum::actingAs($this->ana);

        $this->getJson('/api/avisos')->assertJsonPath('no_leidos', 2);

        $clave = $this->getJson('/api/avisos')->json('items.0.clave');
        $this->postJson('/api/avisos/leer', ['claves' => [$clave]])->assertOk()->assertJsonPath('no_leidos', 1)->assertJsonPath('total', 2);

        $this->postJson('/api/avisos/leer-todos')->assertOk()->assertJsonPath('no_leidos', 0);

        // Se libera la reserva: el aviso desaparece solo
        $reserva->update(['estado' => 'Cancelada']);
        $this->getJson('/api/avisos')->assertJsonPath('total', 1);

        // Lo leído por Ana no cuenta como leído para otro usuario
        Sanctum::actingAs($this->admin);
        $this->getJson('/api/avisos')->assertJsonPath('no_leidos', 1);
    }

    public function test_solicitud_nueva_del_portal_avisa_al_ejecutivo_asignado(): void
    {
        SolicitudPortal::create([
            'codigo' => 'SP-0001', 'nombre' => 'Cliente Web', 'telefono' => '8', 'correo' => 'w@c.cr',
            'usuario_id' => $this->ana->id, 'estado' => 'Nueva',
        ]);

        Sanctum::actingAs($this->ana);
        $this->getJson('/api/avisos')->assertJsonPath('items.0.tipo', 'solicitud_nueva');

        Sanctum::actingAs($this->beto);
        $this->getJson('/api/avisos')->assertJsonPath('total', 0);
    }

    public function test_hay_que_iniciar_sesion_para_ver_avisos(): void
    {
        $this->getJson('/api/avisos')->assertUnauthorized();
    }

    public function test_resumen_diario_solo_llega_a_quien_tiene_pendientes_urgentes_o_proximos(): void
    {
        Mail::fake();

        $this->reserva($this->valla('SJ-001', 'Reservada'), $this->ana, 1);
        $this->contrato($this->valla('SJ-002', 'Alquilada'), $this->beto, 25); // solo "baja": no justifica correo

        $this->artisan('avisos:resumen-diario')->assertSuccessful();

        Mail::assertSent(ResumenDiarioMail::class, 1);
        Mail::assertSent(ResumenDiarioMail::class, fn ($m) => $m->hasTo('ana@sigc.test') && str_contains($m->render(), 'SJ-001') && str_contains($m->render(), 'URGENTE'));
    }

    public function test_resumen_diario_respeta_notificaciones_desactivadas(): void
    {
        Mail::fake();

        Configuracion::actual()->update(['notificaciones_activas' => false]);
        $this->reserva($this->valla('SJ-001', 'Reservada'), $this->ana, 1);

        $this->artisan('avisos:resumen-diario')->assertSuccessful();

        Mail::assertNothingSent();
    }
}
