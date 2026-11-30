<?php

namespace Tests\Feature;

use App\Mail\ContratoPorVencerMail;
use App\Models\Cliente;
use App\Models\Configuracion;
use App\Models\Contrato;
use App\Models\Provincia;
use App\Models\Rol;
use App\Models\Usuario;
use App\Models\Valla;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ContratosSinEjecutivoTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $sistema;

    private Usuario $empresa;

    private Usuario $ana;

    private Usuario $beto;

    private Cliente $cliente;

    private Provincia $provincia;

    protected function setUp(): void
    {
        parent::setUp();

        $roles = [];
        foreach (['Administrador Sistema', 'Administrador Empresa', 'Ejecutivo'] as $n) {
            $roles[$n] = Rol::create(['nombre' => $n, 'descripcion' => 'x']);
        }

        $mk = fn ($nombre, $correo, $rol) => Usuario::create(['rol_id' => $roles[$rol]->id, 'nombre' => $nombre, 'correo' => $correo, 'password' => 'secreto123', 'estado' => 'Activo']);
        $this->sistema = $mk('Sistema', 'sis@x.cr', 'Administrador Sistema');
        $this->empresa = $mk('Empresa', 'emp@x.cr', 'Administrador Empresa');
        $this->ana = $mk('Ana', 'ana@x.cr', 'Ejecutivo');
        $this->beto = $mk('Beto', 'beto@x.cr', 'Ejecutivo');

        $this->provincia = Provincia::create(['nombre' => 'San José']);
        $this->cliente = Cliente::create(['nombre' => 'GEX', 'estado' => 'Activo']);

        Configuracion::actual()->update(['notificaciones_activas' => true]);
    }

    private function contrato(string $codigo, ?int $dias, bool $indefinido = false): Contrato
    {
        $valla = Valla::create(['provincia_id' => $this->provincia->id, 'codigo' => $codigo, 'referencia' => 'r', 'latitud' => 9.9, 'longitud' => -84, 'estado' => 'Alquilada']);

        return Contrato::create([
            'valla_id' => $valla->id, 'cliente_id' => $this->cliente->id, 'usuario_id' => null,
            'codigo' => "CT-{$codigo}", 'monto_usd' => 0,
            'plazo_meses' => $indefinido ? null : 12,
            'fecha_inicio' => now()->subMonths(6)->toDateString(),
            'fecha_fin' => $dias === null ? null : now()->addDays($dias)->toDateString(),
            'estado' => 'Activo', 'indefinido' => $indefinido,
        ]);
    }

    public function test_el_listado_y_el_detalle_funcionan_sin_ejecutivo_y_con_indefinido(): void
    {
        $a = $this->contrato('SJ-001', 40);
        $b = $this->contrato('SJ-002', null, true);

        Sanctum::actingAs($this->sistema);

        $this->getJson('/api/contratos')->assertOk()->assertJsonCount(2);
        $this->getJson("/api/contratos/{$b->id}")->assertOk()
            ->assertJsonPath('indefinido', true)
            ->assertJsonPath('fecha_fin', null)
            ->assertJsonPath('usuario', null);
        $this->getJson('/api/dashboard')->assertOk();
    }

    public function test_los_dos_administradores_asignan_ejecutivo_y_a_todos_los_del_cliente(): void
    {
        $a = $this->contrato('SJ-001', 40);
        $b = $this->contrato('SJ-002', 40);

        Sanctum::actingAs($this->empresa);

        $this->getJson('/api/contratos/ejecutivos')->assertOk()->assertJsonCount(2);

        $this->patchJson("/api/contratos/{$a->id}/ejecutivo", ['usuario_id' => $this->ana->id])
            ->assertOk()->assertJsonPath('cambiados', 1);
        $this->assertSame($this->ana->id, $a->fresh()->usuario_id);
        $this->assertNull($b->fresh()->usuario_id);

        $this->patchJson("/api/contratos/{$a->id}/ejecutivo", ['usuario_id' => $this->beto->id, 'todos_del_cliente' => true])
            ->assertOk()->assertJsonPath('cambiados', 2);
        $this->assertSame($this->beto->id, $b->fresh()->usuario_id);

        Sanctum::actingAs($this->sistema);
        $this->patchJson("/api/contratos/{$a->id}/ejecutivo", ['usuario_id' => $this->ana->id])->assertOk();
    }

    public function test_un_ejecutivo_no_puede_asignar_ni_se_acepta_a_alguien_que_no_es_ejecutivo(): void
    {
        $a = $this->contrato('SJ-001', 40);

        Sanctum::actingAs($this->ana);
        $this->patchJson("/api/contratos/{$a->id}/ejecutivo", ['usuario_id' => $this->ana->id])->assertForbidden();
        $this->getJson('/api/contratos/ejecutivos')->assertForbidden();

        Sanctum::actingAs($this->sistema);
        $this->patchJson("/api/contratos/{$a->id}/ejecutivo", ['usuario_id' => $this->empresa->id])->assertStatus(422);
    }

    public function test_el_ejecutivo_solo_ve_los_contratos_que_ya_le_asignaron(): void
    {
        $a = $this->contrato('SJ-001', 40);
        $this->contrato('SJ-002', 40);
        $a->update(['usuario_id' => $this->ana->id]);

        Sanctum::actingAs($this->ana);
        $this->getJson('/api/contratos')->assertOk()->assertJsonCount(1);
    }

    public function test_recordatorio_sin_ejecutivo_va_a_los_administradores_de_empresa(): void
    {
        Mail::fake();
        $this->contrato('SJ-001', 8);

        $this->artisan('recordatorios:contratos')->assertSuccessful();

        Mail::assertSent(ContratoPorVencerMail::class, fn ($m) => $m->hasTo('emp@x.cr'));
    }

    public function test_recordatorio_con_ejecutivo_sigue_yendo_al_ejecutivo(): void
    {
        Mail::fake();
        $c = $this->contrato('SJ-001', 8);
        $c->update(['usuario_id' => $this->ana->id]);

        $this->artisan('recordatorios:contratos')->assertSuccessful();

        Mail::assertSent(ContratoPorVencerMail::class, fn ($m) => $m->hasTo('ana@x.cr') && ! $m->hasTo('emp@x.cr'));
    }

    public function test_indefinido_no_manda_recordatorios_ni_avisos_ni_se_vence(): void
    {
        Mail::fake();
        $this->contrato('SJ-001', null, true);

        $this->artisan('recordatorios:contratos')->assertSuccessful();
        Mail::assertNothingSent();

        Sanctum::actingAs($this->sistema);
        $this->getJson('/api/avisos')->assertOk();
    }

    public function test_un_administrador_marcado_como_tambien_ejecutivo_recibe_contratos(): void
    {
        $a = $this->contrato('SJ-001', 40);

        Sanctum::actingAs($this->sistema);
        $this->patchJson("/api/contratos/{$a->id}/ejecutivo", ['usuario_id' => $this->empresa->id])->assertStatus(422);

        $this->putJson("/api/usuarios/{$this->empresa->id}", ['tambien_ejecutivo' => true])
            ->assertOk()->assertJsonPath('tambien_ejecutivo', true);

        $this->getJson('/api/contratos/ejecutivos')->assertOk()->assertJsonCount(3);
        $this->patchJson("/api/contratos/{$a->id}/ejecutivo", ['usuario_id' => $this->empresa->id])->assertOk();
        $this->assertSame($this->empresa->id, $a->fresh()->usuario_id);

        Sanctum::actingAs($this->empresa);
        $this->getJson('/api/contratos')->assertOk()->assertJsonCount(1);
    }
}
