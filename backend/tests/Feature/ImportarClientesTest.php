<?php

namespace Tests\Feature;

use App\Models\Cliente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ImportarClientesTest extends TestCase
{
    use RefreshDatabase;

    private function excel(array $filas): string
    {
        $libro = new Spreadsheet();
        $hoja = $libro->getActiveSheet();
        $hoja->setTitle('Clientes');
        $hoja->fromArray(array_merge([['Nombre', 'Cédula', 'Teléfono', 'Correo', 'Dirección']], $filas), null, 'A1');
        $ruta = tempnam(sys_get_temp_dir(), 'cli').'.xlsx';
        (new Xlsx($libro))->save($ruta);

        return $ruta;
    }

    public function test_carga_clientes_solo_con_nombre_y_salta_los_repetidos(): void
    {
        Cliente::create(['nombre' => 'Gigante', 'estado' => 'Activo']);

        $ruta = $this->excel([['GIGANTE'], ['BNCR'], ['bncr'], ['Smart Fit', null, null, 'info@smartfit.cr']]);

        $this->artisan('clientes:importar', ['archivo' => $ruta])->assertSuccessful();

        $this->assertSame(3, Cliente::count());
        $this->assertNull(Cliente::where('nombre', 'BNCR')->first()->cedula);
        $this->assertSame('Activo', Cliente::where('nombre', 'BNCR')->first()->estado);
        $this->assertSame('info@smartfit.cr', Cliente::where('nombre', 'Smart Fit')->first()->correo);
    }

    public function test_simular_no_guarda_nada(): void
    {
        $this->artisan('clientes:importar', ['archivo' => $this->excel([['BNCR']]), '--simular' => true])->assertSuccessful();

        $this->assertSame(0, Cliente::count());
    }

    public function test_un_error_cancela_todo(): void
    {
        $this->artisan('clientes:importar', ['archivo' => $this->excel([['BNCR'], ['X', null, null, 'no-es-correo']])])->assertFailed();

        $this->assertSame(0, Cliente::count());
    }
}
