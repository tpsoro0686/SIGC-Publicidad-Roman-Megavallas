<?php

namespace Tests\Feature;

use App\Models\Provincia;
use App\Models\Rol;
use App\Models\Usuario;
use App\Models\Valla;
use App\Services\PortafolioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PortafolioTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): Usuario
    {
        $r = Rol::firstOrCreate(['nombre' => $rol], ['descripcion' => 'x']);

        return Usuario::create(['rol_id' => $r->id, 'nombre' => 'Ana', 'correo' => $rol . '@x.cr', 'password' => 'secreto123', 'estado' => 'Activo']);
    }

    private function valla(string $codigo, array $extra = []): Valla
    {
        $p = Provincia::firstOrCreate(['nombre' => 'San José']);

        return Valla::create($extra + ['provincia_id' => $p->id, 'codigo' => $codigo, 'referencia' => 'Rotonda de Plaza América. Rotonda de Plaza América, vía Hatillos', 'latitud' => 9.911528, 'longitud' => -84.099278, 'tamano' => '8x5', 'vehiculos_diarios' => 91250, 'precio_normal' => 2050, 'precio_instalacion' => 1100, 'estado' => 'Disponible']);
    }

    public function test_precio_de_agencia_suma_el_porcentaje_a_la_renta(): void
    {
        $s = new PortafolioService();

        $this->assertSame(1250.0, $s->precioAgencia(1000, 25));
        $this->assertSame(1300.0, $s->precioAgencia(1000, 30));
        $this->assertSame(2563.0, $s->precioAgencia(2050, 25));
        $this->assertNull($s->precioAgencia(null, 25));
    }

    public function test_genera_pdf_en_las_tres_versiones(): void
    {
        $this->valla('SJ-001');
        $this->valla('SJ-002');

        Sanctum::actingAs($this->usuario('Ejecutivo'));

        $r = $this->post('/api/portafolio/pdf', ['version' => 'interna', 'estados' => ['Disponible']], ['Accept' => 'application/pdf']);
        $r->assertOk();
        $this->assertStringStartsWith('%PDF', $r->getContent());

        $r = $this->postJson('/api/portafolio/pdf', ['version' => 'afiliada', 'preparado_para' => 'HAVAS', 'ids' => [1]]);
        $r->assertOk();
        $this->assertStringStartsWith('%PDF', $r->getContent());

        $this->postJson('/api/portafolio/pdf', ['version' => 'otra'])->assertUnprocessable();
    }

    public function test_el_contable_no_puede_generar_portafolio(): void
    {
        Sanctum::actingAs($this->usuario('Contable'));
        $this->postJson('/api/portafolio/pdf', ['version' => 'interna'])->assertForbidden();
    }
}
