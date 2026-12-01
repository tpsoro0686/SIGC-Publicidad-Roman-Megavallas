<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Contrato;
use App\Models\Provincia;
use App\Models\Reserva;
use App\Models\Rol;
use App\Models\Usuario;
use App\Models\Valla;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdministradorQueVendeTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $sistema;

    private Usuario $empresa;      // administrador que también vende

    private Usuario $empresaSolo;  // administrador que no vende

    private Usuario $dueno;        // dueño que también vende

    private Usuario $ana;

    private Cliente $cliente;

    private Provincia $provincia;

    protected function setUp(): void
    {
        parent::setUp();

        $roles = [];
        foreach (['Administrador Sistema', 'Administrador Empresa', 'Ejecutivo', 'Dueño'] as $n) {
            $roles[$n] = Rol::create(['nombre' => $n, 'descripcion' => 'x']);
        }

        $mk = fn ($nombre, $rol, $vende = false) => Usuario::create([
            'rol_id' => $roles[$rol]->id, 'nombre' => $nombre, 'correo' => strtolower($nombre).'@x.cr',
            'password' => 'secreto123', 'estado' => 'Activo', 'tambien_ejecutivo' => $vende,
        ]);

        $this->sistema = $mk('Sistema', 'Administrador Sistema');
        $this->empresa = $mk('Empresa', 'Administrador Empresa', true);
        $this->empresaSolo = $mk('Soloadmin', 'Administrador Empresa');
        $this->dueno = $mk('Dueno', 'Dueño', true);
        $this->ana = $mk('Ana', 'Ejecutivo');

        $this->provincia = Provincia::create(['nombre' => 'San José']);
        $this->cliente = Cliente::create(['nombre' => 'GEX', 'estado' => 'Activo']);
    }

    private function valla(string $codigo, string $estado = 'Disponible'): Valla
    {
        return Valla::create(['provincia_id' => $this->provincia->id, 'codigo' => $codigo, 'referencia' => 'r', 'latitud' => 9.9, 'longitud' => -84, 'estado' => $estado]);
    }

    private function contratoDe(?Usuario $u, string $codigo): Contrato
    {
        return Contrato::create([
            'valla_id' => $this->valla($codigo, 'Alquilada')->id, 'cliente_id' => $this->cliente->id, 'usuario_id' => $u?->id,
            'codigo' => "CT-{$codigo}", 'monto_usd' => 100, 'plazo_meses' => 12,
            'fecha_inicio' => now()->subMonth()->toDateString(), 'fecha_fin' => now()->addMonths(11)->toDateString(), 'estado' => 'Activo',
        ]);
    }

    public function test_el_administrador_que_vende_crea_reservas_y_contratos_a_su_nombre(): void
    {
        $v1 = $this->valla('SJ-001');
        $v2 = $this->valla('SJ-002');
        Sanctum::actingAs($this->empresa);

        $this->postJson('/api/reservas', ['valla_id' => $v1->id, 'cliente_id' => $this->cliente->id])->assertCreated();
        $this->assertSame($this->empresa->id, Reserva::first()->usuario_id);

        $this->postJson('/api/contratos', [
            'valla_id' => $v2->id, 'cliente_id' => $this->cliente->id, 'monto_usd' => 500, 'plazo_meses' => 6, 'fecha_inicio' => now()->toDateString(),
            'cliente' => ['cedula' => '3-101', 'telefono' => '8888', 'correo' => 'g@x.cr', 'direccion' => 'San José'],
        ])->assertCreated();
        $this->assertSame($this->empresa->id, Contrato::first()->usuario_id);
    }

    public function test_el_dueno_que_vende_tambien_puede(): void
    {
        $v = $this->valla('SJ-001');
        Sanctum::actingAs($this->dueno);

        $this->postJson('/api/reservas', ['valla_id' => $v->id, 'cliente_id' => $this->cliente->id])->assertCreated();
    }

    public function test_el_administrador_que_no_vende_sigue_sin_poder_crear(): void
    {
        $v = $this->valla('SJ-001');
        Sanctum::actingAs($this->empresaSolo);

        $this->postJson('/api/reservas', ['valla_id' => $v->id, 'cliente_id' => $this->cliente->id])->assertForbidden();
        $this->postJson('/api/clientes', ['nombre' => 'X'])->assertForbidden();
    }

    public function test_ve_todos_los_contratos_pero_solo_modifica_los_suyos(): void
    {
        $mio = $this->contratoDe($this->empresa, 'SJ-001');
        $deAna = $this->contratoDe($this->ana, 'SJ-002');
        $sinDueno = $this->contratoDe(null, 'SJ-003');
        Sanctum::actingAs($this->empresa);

        $this->getJson('/api/contratos')->assertOk()->assertJsonCount(3);

        $datos = ['fecha_inicio' => now()->addYear()->toDateString(), 'plazo_meses' => 6];
        $this->patchJson("/api/contratos/{$deAna->id}/renovar", $datos)->assertStatus(422);
        $this->patchJson("/api/contratos/{$deAna->id}/finalizar")->assertStatus(422);
        $this->patchJson("/api/contratos/{$sinDueno->id}/renovar", $datos)->assertStatus(422);
        $this->patchJson("/api/contratos/{$mio->id}/renovar", $datos)->assertOk();
    }

    public function test_solo_cancela_y_convierte_sus_propias_reservas(): void
    {
        $v = $this->valla('SJ-001', 'Reservada');
        $reserva = Reserva::create([
            'valla_id' => $v->id, 'cliente_id' => $this->cliente->id, 'usuario_id' => $this->ana->id,
            'fecha_reserva' => now()->toDateString(), 'fecha_vencimiento' => now()->addDays(3)->toDateString(), 'estado' => 'Activa',
        ]);

        Sanctum::actingAs($this->empresa);
        $this->patchJson("/api/reservas/{$reserva->id}/cancelar")->assertStatus(422);

        Sanctum::actingAs($this->sistema);
        $this->patchJson("/api/reservas/{$reserva->id}/cancelar")->assertOk();
    }

    public function test_no_edita_vallas_ni_siquiera_marcado(): void
    {
        $v = $this->valla('SJ-001');
        Sanctum::actingAs($this->empresa);

        $this->getJson("/api/vallas/{$v->id}")->assertOk();
        $this->patchJson("/api/vallas/{$v->id}/estado", ['estado' => 'Inactiva'])->assertForbidden();
    }

    public function test_el_dueno_ve_la_lista_de_ejecutivos_pero_no_asigna(): void
    {
        $a = $this->contratoDe(null, 'SJ-001');
        Sanctum::actingAs($this->dueno);

        $this->getJson('/api/contratos/ejecutivos')->assertOk();
        $this->patchJson("/api/contratos/{$a->id}/ejecutivo", ['usuario_id' => $this->ana->id])->assertForbidden();
    }
}
