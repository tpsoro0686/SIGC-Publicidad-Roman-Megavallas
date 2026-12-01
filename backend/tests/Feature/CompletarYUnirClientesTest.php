<?php

namespace Tests\Feature;

use App\Models\Cliente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class CompletarYUnirClientesTest extends TestCase
{
    use RefreshDatabase;

    private function excel(array $filas): string
    {
        $libro = new Spreadsheet();
        $hoja = $libro->getActiveSheet();
        $hoja->setTitle('Datos de clientes');
        $hoja->fromArray(array_merge([['Nombre en el sistema', 'Cédula', 'Teléfono', 'Correo', 'Dirección']], $filas), null, 'A1');
        $ruta = tempnam(sys_get_temp_dir(), 'cmp').'.xlsx';
        (new Xlsx($libro))->save($ruta);

        return $ruta;
    }

    public function test_completa_solo_lo_vacio(): void
    {
        Cliente::create(['nombre' => 'AVOLTA', 'telefono' => '111', 'estado' => 'Activo']);

        $this->artisan('clientes:completar', ['archivo' => $this->excel([['avolta', '3102741470', '999', 'a@avolta.cr', 'San José'], ['NO EXISTE', '1', '1', 'x@x.cr', 'x']])])->assertSuccessful();

        $c = Cliente::where('nombre', 'AVOLTA')->first();
        $this->assertSame('3102741470', $c->cedula);
        $this->assertSame('111', $c->telefono);
        $this->assertSame('a@avolta.cr', $c->correo);
        $this->assertSame('San José', $c->direccion);
    }

    public function test_simular_y_cedula_repetida_no_guardan(): void
    {
        Cliente::create(['nombre' => 'A', 'cedula' => '555', 'estado' => 'Activo']);
        Cliente::create(['nombre' => 'B', 'estado' => 'Activo']);

        $this->artisan('clientes:completar', ['archivo' => $this->excel([['B', '555']])])->assertFailed();
        $this->artisan('clientes:completar', ['archivo' => $this->excel([['B', '777']]), '--simular' => true])->assertSuccessful();

        $this->assertNull(Cliente::where('nombre', 'B')->first()->cedula);
    }

    public function test_une_clientes_y_pasa_los_contratos(): void
    {
        $g = Cliente::create(['nombre' => 'GIGANTE', 'estado' => 'Activo']);
        $r = Cliente::create(['nombre' => 'REPUESTOS GIGANTE', 'cedula' => '3101156677', 'estado' => 'Activo']);
        $p = \App\Models\Provincia::create(['nombre' => 'San José']);
        $valla = \App\Models\Valla::create(['provincia_id' => $p->id, 'codigo' => 'SJ-001', 'referencia' => 'r', 'latitud' => 9.9, 'longitud' => -84, 'estado' => 'Alquilada']);
        $rol = \App\Models\Rol::firstOrCreate(['nombre' => 'Ejecutivo']);
        $ej = \App\Models\Usuario::create(['rol_id' => $rol->id, 'nombre' => 'Ana', 'correo' => 'a@x.cr', 'password' => 'secreto123', 'estado' => 'Activo']);
        \App\Models\Contrato::create(['valla_id' => $valla->id, 'cliente_id' => $g->id, 'usuario_id' => $ej->id, 'codigo' => 'C1', 'monto_usd' => 1, 'plazo_meses' => 1, 'fecha_inicio' => now()->toDateString(), 'fecha_fin' => now()->addMonth()->toDateString(), 'estado' => 'Activo']);

        $this->artisan('clientes:unir', ['sobrante' => 'GIGANTE', 'principal' => 'REPUESTOS GIGANTE'])->assertSuccessful();

        $this->assertNull(Cliente::where('nombre', 'GIGANTE')->first());
        $this->assertSame(1, DB::table('contratos')->where('cliente_id', $r->id)->count());
    }
}
