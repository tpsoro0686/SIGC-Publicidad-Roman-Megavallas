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

class MiDiaTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol, string $correo): Usuario
    {
        $r = Rol::firstOrCreate(['nombre' => $rol], ['descripcion' => 'x']);

        return Usuario::create(['rol_id' => $r->id, 'nombre' => $correo, 'correo' => $correo, 'password' => 'secreto123', 'estado' => 'Activo']);
    }

    private function valla(string $c, string $estado): Valla
    {
        $p = Provincia::firstOrCreate(['nombre' => 'San José']);

        return Valla::create(['provincia_id' => $p->id, 'codigo' => $c, 'referencia' => 'r', 'latitud' => 9.9, 'longitud' => -84, 'estado' => $estado]);
    }

    public function test_muestra_solo_lo_del_ejecutivo_agrupado_por_cliente(): void
    {
        $ana = $this->usuario('Ejecutivo', 'ana@x.cr');
        $beto = $this->usuario('Ejecutivo', 'beto@x.cr');
        $bncr = Cliente::create(['nombre' => 'BNCR', 'estado' => 'Activo']);
        $usj = Cliente::create(['nombre' => 'USJ', 'estado' => 'Activo']);
        $mk = fn ($v, $cli, $u, $fin, $n) => Contrato::create(['valla_id' => $this->valla($v, 'Alquilada')->id, 'cliente_id' => $cli->id, 'usuario_id' => $u->id, 'codigo' => $n, 'monto_usd' => 0, 'plazo_meses' => 12, 'fecha_inicio' => '2026-01-01', 'fecha_fin' => $fin, 'estado' => 'Activo']);

        $mk('SJ-001', $bncr, $ana, now()->addDays(5)->toDateString(), 'K1');
        $mk('SJ-002', $bncr, $ana, now()->addDays(20)->toDateString(), 'K2');
        $mk('SJ-003', $bncr, $ana, now()->addDays(200)->toDateString(), 'K3');
        $mk('SJ-004', $usj, $beto, now()->addDays(3)->toDateString(), 'K4');

        Reserva::create(['valla_id' => $this->valla('SJ-010', 'Reservada')->id, 'cliente_id' => $usj->id, 'usuario_id' => $ana->id, 'fecha_reserva' => now()->toDateString(), 'fecha_vencimiento' => now()->addDay()->toDateString(), 'estado' => 'Activa']);

        Sanctum::actingAs($ana);

        $r = $this->getJson('/api/mi-dia')->assertOk();
        $r->assertJsonPath('resumen.clientes', 1)
            ->assertJsonPath('resumen.vallas', 3)
            ->assertJsonPath('resumen.por_renovar', 1)
            ->assertJsonPath('resumen.reservas', 1)
            ->assertJsonPath('renovar.0.cliente', 'BNCR')
            ->assertJsonPath('renovar.0.dias', 5)
            ->assertJsonCount(2, 'renovar.0.vallas')
            ->assertJsonPath('reservas.0.dias', 1);
    }

    public function test_el_contable_no_tiene_mi_dia(): void
    {
        Sanctum::actingAs($this->usuario('Contable', 'c@x.cr'));

        $this->getJson('/api/mi-dia')->assertForbidden();
    }
}
