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
}
