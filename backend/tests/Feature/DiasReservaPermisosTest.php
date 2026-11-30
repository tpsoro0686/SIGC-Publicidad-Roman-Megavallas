<?php

namespace Tests\Feature;

use App\Models\Configuracion;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DiasReservaPermisosTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): Usuario
    {
        $r = Rol::firstOrCreate(['nombre' => $rol], ['descripcion' => $rol]);

        return Usuario::create([
            'rol_id' => $r->id, 'nombre' => $rol, 'correo' => strtolower(str_replace(' ', '', $rol)).'@sigc.test',
            'password' => 'secreto123', 'estado' => 'Activo',
        ]);
    }

    public function test_ambos_administradores_pueden_cambiar_los_dias_de_reserva(): void
    {
        foreach (['Administrador Sistema' => 4, 'Administrador Empresa' => 6] as $rol => $dias) {
            Sanctum::actingAs($this->usuario($rol));

            $this->patchJson('/api/configuracion/dias-reserva', ['dias_reserva' => $dias])
                ->assertOk()->assertJsonPath('dias_reserva', $dias);

            $this->assertSame($dias, Configuracion::actual()->dias_reserva);
        }
    }

    public function test_el_ejecutivo_no_puede_cambiar_los_dias_de_reserva(): void
    {
        Sanctum::actingAs($this->usuario('Ejecutivo'));

        $this->patchJson('/api/configuracion/dias-reserva', ['dias_reserva' => 30])->assertForbidden();

        $this->assertNotSame(30, Configuracion::actual()->dias_reserva);
    }

    public function test_el_admin_de_empresa_no_puede_cambiar_el_resto_de_la_configuracion(): void
    {
        Sanctum::actingAs($this->usuario('Administrador Empresa'));

        $this->putJson('/api/configuracion', ['dias_reserva' => 9])->assertForbidden();
    }

    public function test_los_dias_deben_estar_entre_1_y_60(): void
    {
        Sanctum::actingAs($this->usuario('Administrador Empresa'));

        $this->patchJson('/api/configuracion/dias-reserva', ['dias_reserva' => 0])->assertUnprocessable();
        $this->patchJson('/api/configuracion/dias-reserva', ['dias_reserva' => 61])->assertUnprocessable();
    }
}
