<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ClienteContactoTest extends TestCase
{
    use RefreshDatabase;

    private function ejecutivo(): Usuario
    {
        $rol = Rol::create(['nombre' => 'Ejecutivo', 'descripcion' => 'x']);

        return Usuario::create(['rol_id' => $rol->id, 'nombre' => 'Ana', 'correo' => 'a@x.cr', 'password' => 'secreto123', 'estado' => 'Activo']);
    }

    public function test_crea_un_cliente_con_persona_de_contacto_y_telefono_directo(): void
    {
        Sanctum::actingAs($this->ejecutivo());

        $this->postJson('/api/clientes', [
            'nombre' => 'GEX', 'cedula' => '3-101-1', 'contacto_nombre' => 'María Rojas', 'contacto_telefono' => '8888-1234',
        ])->assertCreated()
            ->assertJsonPath('contacto_nombre', 'María Rojas')
            ->assertJsonPath('contacto_telefono', '8888-1234');
    }

    public function test_un_cliente_cargado_sin_cedula_se_puede_editar_para_poner_el_contacto(): void
    {
        $cliente = Cliente::create(['nombre' => 'GEX', 'estado' => 'Activo']);
        Sanctum::actingAs($this->ejecutivo());

        $this->putJson("/api/clientes/{$cliente->id}", [
            'nombre' => 'GEX', 'cedula' => null, 'contacto_nombre' => 'Luis', 'contacto_telefono' => '7000-0000',
        ])->assertOk();

        $cliente->refresh();
        $this->assertNull($cliente->cedula);
        $this->assertSame('Luis', $cliente->contacto_nombre);

        $this->getJson("/api/clientes/{$cliente->id}")->assertOk()->assertJsonPath('contacto_telefono', '7000-0000');
    }

    public function test_el_importador_acepta_columnas_de_contacto(): void
    {
        $libro = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $hoja = $libro->getActiveSheet();
        $hoja->setTitle('Clientes');
        $hoja->fromArray([['Nombre', 'Contacto', 'Teléfono contacto'], ['BNCR', 'Pedro', '8000-0000']], null, 'A1');
        $ruta = tempnam(sys_get_temp_dir(), 'c').'.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($libro))->save($ruta);

        $this->artisan('clientes:importar', ['archivo' => $ruta])->assertSuccessful();

        $this->assertSame('Pedro', Cliente::where('nombre', 'BNCR')->first()->contacto_nombre);
    }

    public function test_solo_mios_muestra_los_clientes_con_contrato_o_reserva_del_ejecutivo(): void
    {
        $ana = $this->ejecutivo();
        $rol = $ana->rol;
        $beto = Usuario::create(['rol_id' => $rol->id, 'nombre' => 'Beto', 'correo' => 'b@x.cr', 'password' => 'secreto123', 'estado' => 'Activo']);
        $provincia = \App\Models\Provincia::create(['nombre' => 'San José']);
        $mk = fn ($c) => \App\Models\Valla::create(['provincia_id' => $provincia->id, 'codigo' => $c, 'referencia' => 'r', 'latitud' => 9.9, 'longitud' => -84, 'estado' => 'Alquilada']);

        $deAna = Cliente::create(['nombre' => 'DE ANA', 'estado' => 'Activo']);
        $conReserva = Cliente::create(['nombre' => 'RESERVA ANA', 'estado' => 'Activo']);
        $deBeto = Cliente::create(['nombre' => 'DE BETO', 'estado' => 'Activo']);

        \App\Models\Contrato::create(['valla_id' => $mk('SJ-001')->id, 'cliente_id' => $deAna->id, 'usuario_id' => $ana->id, 'codigo' => 'C1', 'monto_usd' => 1, 'plazo_meses' => 1, 'fecha_inicio' => now()->toDateString(), 'fecha_fin' => now()->addMonth()->toDateString(), 'estado' => 'Activo']);
        \App\Models\Contrato::create(['valla_id' => $mk('SJ-002')->id, 'cliente_id' => $deBeto->id, 'usuario_id' => $beto->id, 'codigo' => 'C2', 'monto_usd' => 1, 'plazo_meses' => 1, 'fecha_inicio' => now()->toDateString(), 'fecha_fin' => now()->addMonth()->toDateString(), 'estado' => 'Activo']);
        \App\Models\Reserva::create(['valla_id' => $mk('SJ-003')->id, 'cliente_id' => $conReserva->id, 'usuario_id' => $ana->id, 'fecha_reserva' => now()->toDateString(), 'fecha_vencimiento' => now()->addDays(3)->toDateString(), 'estado' => 'Activa']);

        Sanctum::actingAs($ana);

        $this->getJson('/api/clientes')->assertOk()->assertJsonCount(3);
        $this->getJson('/api/clientes?solo_mios=1')->assertOk()->assertJsonCount(2)
            ->assertJsonFragment(['nombre' => 'DE ANA'])->assertJsonFragment(['nombre' => 'RESERVA ANA']);

        $this->getJson("/api/clientes?ejecutivo={$beto->id}")->assertOk()->assertJsonCount(1)->assertJsonFragment(['nombre' => 'DE BETO']);

        \App\Models\Contrato::where('codigo', 'C2')->update(['usuario_id' => null]);
        $this->getJson('/api/clientes?ejecutivo=sin')->assertOk()->assertJsonCount(1)->assertJsonFragment(['nombre' => 'DE BETO']);
    }
}
