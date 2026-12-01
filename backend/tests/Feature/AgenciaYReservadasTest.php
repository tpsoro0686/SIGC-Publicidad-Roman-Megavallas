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

class AgenciaYReservadasTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol = 'Ejecutivo', string $correo = 'a@x.cr'): Usuario
    {
        $r = Rol::firstOrCreate(['nombre' => $rol], ['descripcion' => 'x']);

        return Usuario::create(['rol_id' => $r->id, 'nombre' => 'Ana', 'correo' => $correo, 'password' => 'secreto123', 'estado' => 'Activo']);
    }

    private function valla(string $codigo, string $estado = 'Disponible'): Valla
    {
        $p = Provincia::firstOrCreate(['nombre' => 'San José']);

        return Valla::create(['provincia_id' => $p->id, 'codigo' => $codigo, 'referencia' => 'r', 'latitud' => 9.9, 'longitud' => -84, 'estado' => $estado]);
    }

    public function test_cliente_con_agencia_no_necesita_cedula_propia(): void
    {
        Sanctum::actingAs($this->usuario());

        $this->postJson('/api/clientes', ['nombre' => 'RECOPE', 'via_agencia' => true])->assertUnprocessable();

        $this->postJson('/api/clientes', ['nombre' => 'RECOPE', 'via_agencia' => true, 'agencia_nombre' => 'HAVAS', 'agencia_cedula' => '3-101-9'])
            ->assertCreated()
            ->assertJsonPath('via_agencia', true)
            ->assertJsonPath('agencia_nombre', 'HAVAS')
            ->assertJsonPath('datos_completos', false);

        $this->postJson('/api/clientes', ['nombre' => 'OTRO'])->assertUnprocessable();
    }

    public function test_contrato_por_agencia_pide_datos_de_la_agencia_y_no_del_cliente(): void
    {
        $ana = $this->usuario();
        $valla = $this->valla('SJ-001');
        Sanctum::actingAs($ana);

        $base = ['valla_id' => $valla->id, 'cliente_nombre' => 'RECOPE', 'monto_usd' => 100, 'plazo_meses' => 3, 'fecha_inicio' => now()->toDateString()];

        $this->postJson('/api/contratos', $base + ['cliente' => ['via_agencia' => true, 'agencia_nombre' => 'HAVAS']])
            ->assertUnprocessable()->assertJsonValidationErrors(['cliente.agencia_cedula', 'cliente.agencia_correo']);

        $this->postJson('/api/contratos', $base + ['cliente' => [
            'via_agencia' => true, 'agencia_nombre' => 'HAVAS', 'agencia_cedula' => '3-101-9',
            'agencia_telefono' => '2222-2222', 'agencia_correo' => 'h@havas.cr', 'agencia_direccion' => 'San José',
        ]])->assertCreated();

        $cliente = Cliente::where('nombre', 'RECOPE')->first();
        $this->assertTrue($cliente->via_agencia);
        $this->assertNull($cliente->cedula);
        $this->assertTrue($cliente->datosCompletos());
    }

    public function test_ranking_cuenta_clientes_y_vallas_por_ejecutivo(): void
    {
        $ana = $this->usuario();
        $cliente = Cliente::create(['nombre' => 'C', 'estado' => 'Activo']);
        foreach (['SJ-001', 'SJ-002'] as $i => $c) {
            Contrato::create(['valla_id' => $this->valla($c, 'Alquilada')->id, 'cliente_id' => $cliente->id, 'usuario_id' => $ana->id, 'codigo' => "C{$i}", 'monto_usd' => 0, 'plazo_meses' => 12, 'fecha_inicio' => '2026-01-01', 'fecha_fin' => '2027-01-01', 'estado' => 'Activo']);
        }
        $admin = $this->usuario('Administrador Sistema', 'adm@x.cr');
        Sanctum::actingAs($admin);

        $this->getJson('/api/dashboard')->assertOk()
            ->assertJsonPath('ranking_ejecutivos.0.contratos', 1)
            ->assertJsonPath('ranking_ejecutivos.0.vallas', 2)
            ->assertJsonPath('ranking_ejecutivos.0.contratos_mes', 0);
    }

    public function test_valla_reservada_sin_reserva_se_puede_completar_con_cliente(): void
    {
        $ana = $this->usuario();
        $valla = $this->valla('SJ-001', 'Reservada');
        Sanctum::actingAs($ana);

        $fecha = now()->addDays(20)->toDateString();

        $this->postJson('/api/reservas', ['valla_id' => $valla->id, 'cliente_nombre' => 'ACME', 'cliente_telefono' => '8888', 'cliente_correo' => 'a@acme.cr', 'fecha_vencimiento' => $fecha])
            ->assertCreated()->assertJsonPath('fecha_vencimiento', $fecha);

        $this->assertSame('Reservada', $valla->fresh()->estado);

        // Ya con reserva activa no se puede reservar otra vez
        $this->postJson('/api/reservas', ['valla_id' => $valla->id, 'cliente_nombre' => 'OTRO', 'cliente_telefono' => '8888', 'cliente_correo' => 'o@o.cr'])
            ->assertUnprocessable();
    }

    public function test_un_contrato_por_cliente_con_varias_vallas(): void
    {
        $ana = $this->usuario();
        $a = Cliente::create(['nombre' => 'BNCR', 'estado' => 'Activo']);
        $b = Cliente::create(['nombre' => 'USJ', 'estado' => 'Activo']);
        $mk = fn ($codigo, $cliente, $n) => Contrato::create(['valla_id' => $this->valla($codigo, 'Alquilada')->id, 'cliente_id' => $cliente->id, 'usuario_id' => $ana->id, 'codigo' => $n, 'monto_usd' => 0, 'plazo_meses' => 12, 'fecha_inicio' => '2026-01-01', 'fecha_fin' => '2027-01-01', 'estado' => 'Activo']);

        $c1 = $mk('SJ-001', $a, 'K1');
        $c2 = $mk('SJ-002', $a, 'K2');
        $c3 = $mk('SJ-003', $b, 'K3');

        $this->assertSame($c1->contrato_cliente_id, $c2->contrato_cliente_id);
        $this->assertNotSame($c1->contrato_cliente_id, $c3->contrato_cliente_id);
        $this->assertMatchesRegularExpression('/^CC-\d{4}$/', $c1->contratoCliente->codigo);

        Sanctum::actingAs($this->usuario('Administrador Sistema', 'adm@x.cr'));

        $this->getJson('/api/contratos/resumen')->assertOk()
            ->assertJsonPath('activos', 2)
            ->assertJsonPath('total', 2)
            ->assertJsonPath('vallas_activas', 3);
        $this->getJson('/api/contratos')->assertOk()->assertJsonFragment(['codigo' => $c3->contratoCliente->codigo]);
    }

    public function test_unir_clientes_junta_tambien_su_contrato(): void
    {
        $ana = $this->usuario();
        $g = Cliente::create(['nombre' => 'GIGANTE', 'estado' => 'Activo']);
        $r = Cliente::create(['nombre' => 'REPUESTOS GIGANTE', 'estado' => 'Activo']);
        foreach ([['SJ-001', $g], ['SJ-002', $r]] as $i => [$c, $cli]) {
            Contrato::create(['valla_id' => $this->valla($c, 'Alquilada')->id, 'cliente_id' => $cli->id, 'usuario_id' => $ana->id, 'codigo' => "U{$i}", 'monto_usd' => 0, 'plazo_meses' => 12, 'fecha_inicio' => '2026-01-01', 'fecha_fin' => '2027-01-01', 'estado' => 'Activo']);
        }

        $this->artisan('clientes:unir', ['sobrante' => 'GIGANTE', 'principal' => 'REPUESTOS GIGANTE'])->assertSuccessful();

        $this->assertSame(1, \App\Models\ContratoCliente::count());
        $this->assertSame(2, \App\Models\ContratoCliente::first()->lineas()->count());
    }
}
