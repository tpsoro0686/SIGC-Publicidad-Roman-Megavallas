<?php

namespace Tests\Feature;

use App\Models\Provincia;
use App\Models\Rol;
use App\Models\Usuario;
use App\Models\Valla;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VallaSoloSistemaTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): Usuario
    {
        $r = Rol::firstOrCreate(['nombre' => $rol], ['descripcion' => 'x']);

        return Usuario::create(['rol_id' => $r->id, 'nombre' => 'Ana', 'correo' => $rol . '@x.cr', 'password' => 'secreto123', 'estado' => 'Activo']);
    }

    public function test_editar_y_archivar_vallas_es_solo_del_administrador_del_sistema(): void
    {
        $p = Provincia::create(['nombre' => 'San José']);
        $valla = Valla::create(['provincia_id' => $p->id, 'codigo' => 'SJ-001', 'referencia' => 'A. B', 'latitud' => 9.9, 'longitud' => -84.1, 'estado' => 'Disponible']);

        foreach (['Ejecutivo', 'Administrador Empresa', 'Dueño', 'Contable'] as $rol) {
            Sanctum::actingAs($this->usuario($rol));
            $this->putJson("/api/vallas/{$valla->id}", ['referencia' => 'X'])->assertForbidden();
            $this->patchJson("/api/vallas/{$valla->id}/estado", ['estado' => 'Inactiva'])->assertForbidden();
        }

        Sanctum::actingAs($this->usuario('Administrador Sistema'));
        $this->patchJson("/api/vallas/{$valla->id}/estado", ['estado' => 'Inactiva'])->assertStatus(200);
    }
}
