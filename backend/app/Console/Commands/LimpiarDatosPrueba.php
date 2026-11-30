<?php

namespace App\Console\Commands;

use App\Models\Rol;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class LimpiarDatosPrueba extends Command
{
    protected $signature = 'sigc:limpiar-datos-prueba
                            {--force : No pedir confirmación escrita}
                            {--conservar-usuarios : No borrar los usuarios (ni sus sesiones) y no crear administrador}';

    protected $description = 'Borra los datos de prueba y crea el administrador real. Con --conservar-usuarios deja los usuarios como están. Conserva roles, provincias y configuración.';

    /** Tablas que se vacían por completo (se desactivan las llaves foráneas). */
    private const TABLAS = [
        'bitacora',
        'pagos_portal',
        'solicitud_portal_vallas',
        'solicitudes_portal',
        'lista_espera',
        'avisos_leidos',
        'reportes',
        'contratos',
        'reservas',
        'fotos_vallas',
        'vallas',
        'clientes',
        'personal_access_tokens',
        'jobs',
        'failed_jobs',
        'cache',
        'cache_locks',
        'usuarios',
    ];

    public function handle(): int
    {
        $rol = Rol::where('nombre', 'Administrador Sistema')->first();

        if (! $rol) {
            $this->error('No existe el rol "Administrador Sistema". Corre primero: php artisan db:seed --class=RolSeeder');

            return self::FAILURE;
        }

        $conservar = (bool) $this->option('conservar-usuarios');
        $tablas = $this->tablasABorrar($conservar);

        $this->info('Se CONSERVAN: roles, provincias, configuración'.($conservar ? ' y USUARIOS.' : '.'));
        $this->newLine();
        $this->info('Se BORRAN:');

        foreach ($tablas as $tabla) {
            if (Schema::hasTable($tabla)) {
                $this->line(sprintf('  - %-24s %d registro(s)', $tabla, DB::table($tabla)->count()));
            }
        }

        $nombre = $correo = $password = null;

        if (! $conservar) {
            $this->newLine();
            $this->info('Como se borran todos los usuarios, hay que crear el administrador con el que vas a entrar.');

            $nombre = trim((string) $this->ask('Nombre del administrador'));
            $correo = trim((string) $this->ask('Correo del administrador'));

            if ($nombre === '' || ! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                $this->error('Nombre o correo inválido. No se borró nada.');

                return self::FAILURE;
            }

            $password = (string) $this->secret('Contraseña (mínimo 8 caracteres)');

            if (strlen($password) < 8) {
                $this->error('La contraseña es demasiado corta. No se borró nada.');

                return self::FAILURE;
            }

            if ($password !== (string) $this->secret('Repite la contraseña')) {
                $this->error('Las contraseñas no coinciden. No se borró nada.');

                return self::FAILURE;
            }
        }

        if (! $this->option('force')) {
            $this->newLine();
            $respuesta = $this->ask('Esta acción NO se puede deshacer. Escribe BORRAR para continuar');

            if ($respuesta !== 'BORRAR') {
                $this->warn('Cancelado. No se borró nada.');

                return self::SUCCESS;
            }
        }

        // Archivos generados por reportes (PDF y Excel) antes de perder las rutas
        foreach (DB::table('reportes')->get(['archivo_pdf', 'archivo_excel']) as $fila) {
            foreach ([$fila->archivo_pdf, $fila->archivo_excel] as $ruta) {
                if ($ruta && Storage::disk('local')->exists($ruta)) {
                    Storage::disk('local')->delete($ruta);
                }
            }
        }

        Schema::disableForeignKeyConstraints();

        try {
            foreach ($tablas as $tabla) {
                if (Schema::hasTable($tabla)) {
                    DB::table($tabla)->truncate();
                }
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        if ($conservar) {
            $this->newLine();
            $this->info('Listo. Datos de prueba eliminados. Los usuarios siguen igual.');

            return self::SUCCESS;
        }

        DB::table('usuarios')->insert([
            'rol_id' => $rol->id,
            'nombre' => $nombre,
            'correo' => $correo,
            'password' => Hash::make($password),
            'estado' => 'Activo',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->newLine();
        $this->info("Listo. Datos de prueba eliminados. Ya puedes entrar con {$correo}.");

        return self::SUCCESS;
    }

    /** @return list<string> */
    private function tablasABorrar(bool $conservarUsuarios): array
    {
        if (! $conservarUsuarios) {
            return self::TABLAS;
        }

        // Los usuarios y sus sesiones (tokens) se quedan. Las marcas de avisos leídos sí se borran: los números de ID se reinician.
        return array_values(array_diff(self::TABLAS, ['usuarios', 'personal_access_tokens']));
    }
}
