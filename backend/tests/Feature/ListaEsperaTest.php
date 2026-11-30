<?php

namespace Tests\Feature;

use App\Mail\ListaEsperaAvisoMail;
use App\Mail\ListaEsperaReservadaMail;
use App\Models\Cliente;
use App\Models\Configuracion;
use App\Models\Contrato;
use App\Models\ListaEspera;
use App\Models\Provincia;
use App\Models\Reserva;
use App\Models\Rol;
use App\Models\Usuario;
use App\Models\Valla;
use App\Services\ListaEsperaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ListaEsperaTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $ana;

    private Usuario $beto;

    private Valla $valla;

    protected function setUp(): void
    {
        parent::setUp();

        $rol = Rol::create(['nombre' => 'Ejecutivo', 'descripcion' => 'Ejecutivo']);

        $this->ana = Usuario::create(['rol_id' => $rol->id, 'nombre' => 'Ana', 'correo' => 'ana@sigc.test', 'password' => 'secreto123', 'estado' => 'Activo']);
        $this->beto = Usuario::create(['rol_id' => $rol->id, 'nombre' => 'Beto', 'correo' => 'beto@sigc.test', 'password' => 'secreto123', 'estado' => 'Activo']);

        $provincia = Provincia::create(['nombre' => 'San José']);

        $this->valla = Valla::create([
            'provincia_id' => $provincia->id, 'codigo' => 'SJ-001', 'referencia' => 'Ref',
            'latitud' => 9.93, 'longitud' => -84.08, 'estado' => 'Alquilada',
        ]);

        Configuracion::actual()->update(['dias_reserva' => 4]);
    }

    private function cuerpo(array $extra = []): array
    {
        return array_merge([
            'valla_id' => $this->valla->id,
            'cliente_nombre' => 'María Fernández',
            'cliente_telefono' => '88881234',
            'cliente_correo' => 'maria@correo.cr',
        ], $extra);
    }

    public function test_se_agrega_a_la_lista_solo_si_la_valla_esta_ocupada_y_sin_repetir(): void
    {
        Sanctum::actingAs($this->ana);

        $this->postJson('/api/lista-espera', $this->cuerpo())->assertCreated()->assertJsonPath('posicion', null);

        $this->postJson('/api/lista-espera', $this->cuerpo())->assertStatus(422)->assertJsonValidationErrors('cliente_correo');

        $this->valla->update(['estado' => 'Mantenimiento']);
        $this->postJson('/api/lista-espera', $this->cuerpo(['cliente_correo' => 'otro@correo.cr']))->assertStatus(422);

        $disponible = Valla::create(['provincia_id' => $this->valla->provincia_id, 'codigo' => 'SJ-002', 'referencia' => 'R', 'latitud' => 9.9, 'longitud' => -84.1, 'estado' => 'Disponible']);
        $this->postJson('/api/lista-espera', $this->cuerpo(['valla_id' => $disponible->id]))->assertStatus(422)->assertJsonValidationErrors('valla_id');

        $this->postJson('/api/lista-espera', ['valla_id' => $this->valla->id])->assertStatus(422)
            ->assertJsonValidationErrors(['cliente_nombre', 'cliente_telefono', 'cliente_correo']);
    }

    public function test_al_liberarse_la_valla_se_reserva_para_el_primero_y_se_avisa(): void
    {
        Mail::fake();
        Configuracion::actual()->update(['notificaciones_activas' => true]);

        Sanctum::actingAs($this->ana);
        $this->postJson('/api/lista-espera', $this->cuerpo())->assertCreated();

        Sanctum::actingAs($this->beto);
        $this->postJson('/api/lista-espera', $this->cuerpo(['cliente_nombre' => 'Pedro', 'cliente_correo' => 'pedro@correo.cr']))->assertCreated();

        $lista = $this->getJson('/api/lista-espera?estado=En espera')->assertOk()->json();
        $this->assertSame([1, 2], array_column($lista, 'posicion'));

        // La valla se libera (por ejemplo, venció el contrato)
        $this->valla->update(['estado' => 'Disponible']);

        $this->assertSame('Reservada', $this->valla->fresh()->estado);

        $reserva = Reserva::first();
        $this->assertSame($this->ana->id, $reserva->usuario_id);
        $this->assertSame('María Fernández', $reserva->cliente->nombre);
        $this->assertSame(now()->addDays(4)->toDateString(), $reserva->fecha_vencimiento->toDateString());

        $this->assertSame('Atendida', ListaEspera::orderBy('id')->first()->estado);
        $this->assertSame('En espera', ListaEspera::orderBy('id')->skip(1)->first()->estado);

        Mail::assertSent(ListaEsperaReservadaMail::class, fn ($m) => $m->hasTo('ana@sigc.test'));

        // Si esa reserva vence, la valla pasa al siguiente de la fila
        $reserva->update(['estado' => 'Vencida']);
        $this->valla->fresh()->update(['estado' => 'Disponible']);

        $this->assertSame('Pedro', Reserva::latest('id')->first()->cliente->nombre);
        $this->assertSame($this->beto->id, Reserva::latest('id')->first()->usuario_id);
    }

    public function test_solo_el_ejecutivo_a_cargo_puede_quitar_a_un_cliente(): void
    {
        Sanctum::actingAs($this->ana);
        $id = $this->postJson('/api/lista-espera', $this->cuerpo())->json('id');

        Sanctum::actingAs($this->beto);
        $this->patchJson("/api/lista-espera/{$id}/cancelar")->assertStatus(422);

        Sanctum::actingAs($this->ana);
        $this->patchJson("/api/lista-espera/{$id}/cancelar")->assertOk()->assertJsonPath('estado', 'Cancelada');

        // Cancelado: ya no se reserva al liberarse la valla
        $this->valla->update(['estado' => 'Disponible']);
        $this->assertSame(0, Reserva::count());
    }

    public function test_aviso_previo_una_sola_vez_al_ejecutivo_del_primero(): void
    {
        Mail::fake();
        Configuracion::actual()->update(['notificaciones_activas' => true, 'dias_aviso_lista_espera' => 7]);

        $cliente = Cliente::create(['nombre' => 'Actual', 'cedula' => '1-1111-1111']);
        Contrato::create([
            'valla_id' => $this->valla->id, 'cliente_id' => $cliente->id, 'usuario_id' => $this->beto->id,
            'codigo' => 'CT-1', 'monto_usd' => 1200, 'plazo_meses' => 12,
            'fecha_inicio' => now()->subMonths(12)->addDays(5)->toDateString(), 'fecha_fin' => now()->addDays(5)->toDateString(), 'estado' => 'Activo',
        ]);

        Sanctum::actingAs($this->ana);
        $this->postJson('/api/lista-espera', $this->cuerpo())->assertCreated();

        $servicio = app(ListaEsperaService::class);

        $this->assertSame(1, $servicio->enviarAvisosPrevios());
        $this->assertSame(0, $servicio->enviarAvisosPrevios());

        Mail::assertSent(ListaEsperaAvisoMail::class, 1);
        Mail::assertSent(ListaEsperaAvisoMail::class, fn ($m) => $m->hasTo('ana@sigc.test'));
    }

    public function test_la_valla_muestra_cuantos_clientes_estan_en_espera(): void
    {
        Sanctum::actingAs($this->ana);

        $this->getJson("/api/vallas/{$this->valla->id}")->assertOk()->assertJsonPath('en_espera', 0);

        $this->postJson('/api/lista-espera', $this->cuerpo())->assertCreated();
        $this->postJson('/api/lista-espera', $this->cuerpo(['cliente_correo' => 'otro@correo.cr']))->assertCreated();

        $this->getJson("/api/vallas/{$this->valla->id}")->assertJsonPath('en_espera', 2);

        $lista = $this->getJson('/api/vallas')->assertOk()->json('data');
        $this->assertSame(2, $lista[0]['en_espera']);

        $this->getJson("/api/lista-espera?valla_id={$this->valla->id}&estado=En espera")->assertOk()->assertJsonCount(2);
    }

    public function test_lista_visible_para_cualquier_rol_del_sistema(): void
    {
        $rol = Rol::create(['nombre' => 'Dueño', 'descripcion' => 'Dueño']);
        $dueno = Usuario::create(['rol_id' => $rol->id, 'nombre' => 'Dueño', 'correo' => 'd@sigc.test', 'password' => 'secreto123', 'estado' => 'Activo']);

        Sanctum::actingAs($dueno);

        $this->getJson('/api/lista-espera')->assertOk();
        $this->postJson('/api/lista-espera', $this->cuerpo())->assertForbidden();
    }
}
