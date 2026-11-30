<?php

namespace Tests\Feature;

use App\Models\Configuracion;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ConfiguracionPermisosTest extends TestCase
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

    private function cuerpo(array $extra = []): array
    {
        return array_merge([
            'empresa' => 'Publicidad Román', 'cedula_tipo' => 'juridica', 'tipo_cambio' => 520, 'tipo_cambio_auto' => false,
            'comision_ejecutivo_pct' => 5, 'dias_aviso_vencimiento' => 30, 'dias_reserva' => 4, 'dias_aviso_lista_espera' => 7,
            'notificaciones_activas' => true, 'notificaciones_correo_remitente' => 'nuevo@correo.cr', 'notificaciones_nombre_remitente' => 'Nuevo',
        ], $extra);
    }

    public function test_admin_de_empresa_edita_todo_menos_notificaciones(): void
    {
        Configuracion::actual()->update(['notificaciones_activas' => false, 'notificaciones_correo_remitente' => 'viejo@correo.cr']);

        Sanctum::actingAs($this->usuario('Administrador Empresa'));

        $this->putJson('/api/configuracion', $this->cuerpo(['dias_reserva' => 6]))->assertOk();

        $config = Configuracion::actual();

        $this->assertSame(6, $config->dias_reserva);
        $this->assertSame('Publicidad Román', $config->empresa);
        $this->assertFalse((bool) $config->notificaciones_activas);
        $this->assertSame('viejo@correo.cr', $config->notificaciones_correo_remitente);
    }

    public function test_admin_de_empresa_no_puede_activar_el_modo_mantenimiento(): void
    {
        Sanctum::actingAs($this->usuario('Administrador Empresa'));

        $this->postJson('/api/configuracion/mantenimiento', ['activar' => true])->assertForbidden();
    }

    public function test_admin_del_sistema_si_cambia_las_notificaciones(): void
    {
        Sanctum::actingAs($this->usuario('Administrador Sistema'));

        $this->putJson('/api/configuracion', $this->cuerpo())->assertOk();

        $this->assertSame('nuevo@correo.cr', Configuracion::actual()->notificaciones_correo_remitente);
    }

    public function test_el_ejecutivo_no_puede_cambiar_la_configuracion(): void
    {
        Sanctum::actingAs($this->usuario('Ejecutivo'));

        $this->putJson('/api/configuracion', $this->cuerpo())->assertForbidden();
    }
}
