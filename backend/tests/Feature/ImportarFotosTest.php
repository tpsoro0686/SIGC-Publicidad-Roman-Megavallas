<?php

namespace Tests\Feature;

use App\Models\FotoValla;
use App\Models\Provincia;
use App\Models\Valla;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ImportarFotosTest extends TestCase
{
    use RefreshDatabase;

    private string $carpeta;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->carpeta = sys_get_temp_dir().'/fotos'.uniqid();
        mkdir($this->carpeta.'/Sub', 0777, true);
        file_put_contents($this->carpeta.'/Sub/a.jpeg', 'x');
        file_put_contents($this->carpeta.'/Sub/b.jpeg', 'y');

        $p = Provincia::create(['nombre' => 'San José']);
        Valla::create(['provincia_id' => $p->id, 'codigo' => 'SJ-001', 'referencia' => 'r', 'latitud' => 9.9, 'longitud' => -84, 'estado' => 'Disponible']);
    }

    private function excel(array $filas): string
    {
        $libro = new Spreadsheet();
        $hoja = $libro->getActiveSheet();
        $hoja->setTitle('Fotos');
        $hoja->fromArray(array_merge([['Archivo', 'Código']], $filas), null, 'A1');
        $ruta = tempnam(sys_get_temp_dir(), 'f').'.xlsx';
        (new Xlsx($libro))->save($ruta);

        return $ruta;
    }

    public function test_sube_fotos_con_codigo_y_salta_las_vacias_y_no_duplica(): void
    {
        $x = $this->excel([['Sub/a.jpeg', 'sj-001'], ['Sub/b.jpeg', null]]);

        $this->artisan('fotos:importar', ['carpeta' => $this->carpeta, 'archivo' => $x])->assertSuccessful();
        $this->artisan('fotos:importar', ['carpeta' => $this->carpeta, 'archivo' => $x])->assertSuccessful();

        $this->assertSame(1, FotoValla::count());
        Storage::disk('public')->assertExists(FotoValla::first()->ruta_archivo);
    }

    public function test_error_cancela_todo_y_simular_no_guarda(): void
    {
        $this->artisan('fotos:importar', ['carpeta' => $this->carpeta, 'archivo' => $this->excel([['Sub/a.jpeg', 'SJ-001'], ['Sub/b.jpeg', 'XX-999']])])->assertFailed();
        $this->artisan('fotos:importar', ['carpeta' => $this->carpeta, 'archivo' => $this->excel([['Sub/a.jpeg', 'SJ-001']]), '--simular' => true])->assertSuccessful();

        $this->assertSame(0, FotoValla::count());
    }
}
