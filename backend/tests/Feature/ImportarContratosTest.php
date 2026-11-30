<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Contrato;
use App\Models\Provincia;
use App\Models\Rol;
use App\Models\Usuario;
use App\Models\Valla;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ImportarContratosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $rol = Rol::create(['nombre' => 'Administrador Sistema', 'descripcion' => 'x']);
        Usuario::create(['rol_id' => $rol->id, 'nombre' => 'Admin', 'correo' => 'a@x.cr', 'password' => 'secreto123', 'estado' => 'Activo']);
        $p = Provincia::create(['nombre' => 'San José']);
        foreach (['SJ-001', 'SJ-002'] as $c) {
            Valla::create(['provincia_id' => $p->id, 'codigo' => $c, 'referencia' => 'r', 'latitud' => 9.9, 'longitud' => -84, 'estado' => 'Alquilada']);
        }
        Cliente::create(['nombre' => 'GEX', 'estado' => 'Activo']);
    }

    private function excel(array $filas): string
    {
        $libro = new Spreadsheet();
        $hoja = $libro->getActiveSheet();
        $hoja->setTitle('Contratos');
        $hoja->fromArray(array_merge([['Código valla', 'Cliente', 'Plazo (meses)', 'Fecha inicio', 'Fecha término', 'Observación']], $filas), null, 'A1');
        $ruta = tempnam(sys_get_temp_dir(), 'c').'.xlsx';
        (new Xlsx($libro))->save($ruta);

        return $ruta;
    }

    public function test_carga_contratos_activos_con_monto_cero_y_sin_cambiar_la_valla(): void
    {
        $x = $this->excel([['SJ-001', 'gex', 12, '2026-08-28', '2027-08-28', null]]);

        $this->artisan('contratos:importar', ['archivo' => $x])->assertSuccessful();

        $c = Contrato::first();
        $this->assertSame('Activo', $c->estado);
        $this->assertSame('CT-SJ-001-08-26', $c->codigo);
        $this->assertSame('2027-08-28', $c->fecha_fin->toDateString());
        $this->assertEquals(0, $c->monto_usd);
        $this->assertSame('Alquilada', Valla::where('codigo', 'SJ-001')->first()->estado);
        $this->assertNull($c->usuario_id);
    }

    public function test_un_error_cancela_todo_y_simular_no_guarda(): void
    {
        $this->artisan('contratos:importar', ['archivo' => $this->excel([
            ['SJ-001', 'GEX', 12, '2026-08-28', '2027-08-28', null],
            ['SJ-002', 'NO EXISTE', 12, '2026-08-28', '2027-08-28', null],
        ])])->assertFailed();

        $this->artisan('contratos:importar', ['archivo' => $this->excel([['SJ-001', 'GEX', 12, '2026-08-28', '2027-08-28', null]]), '--simular' => true])->assertSuccessful();

        $this->assertSame(0, Contrato::count());
    }

    public function test_no_repite_contrato_activo_de_la_misma_valla(): void
    {
        $x = $this->excel([['SJ-001', 'GEX', 12, '2026-08-28', '2027-08-28', null]]);
        $this->artisan('contratos:importar', ['archivo' => $x])->assertSuccessful();
        $this->artisan('contratos:importar', ['archivo' => $x])->assertFailed();

        $this->assertSame(1, Contrato::count());
    }

    public function test_indefinido_se_guarda_sin_plazo_ni_fecha_de_termino(): void
    {
        $this->artisan('contratos:importar', ['archivo' => $this->excel([['SJ-001', 'GEX', 'Indefinido', null, null, null]])])->assertSuccessful();

        $c = Contrato::first();
        $this->assertTrue($c->indefinido);
        $this->assertNull($c->plazo_meses);
        $this->assertNull($c->fecha_fin);
        $this->assertSame('Activo', $c->estado);
        $this->assertFalse($c->puedeEliminarse());
        $this->assertSame(0, \Illuminate\Support\Facades\Artisan::call('contratos:vencer'));
        $this->assertSame('Activo', $c->fresh()->estado);
    }
}
