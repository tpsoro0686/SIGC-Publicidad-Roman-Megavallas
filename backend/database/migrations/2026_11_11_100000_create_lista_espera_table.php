<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lista_espera', function (Blueprint $table) {
            $table->id();
            $table->foreignId('valla_id')->constrained('vallas');
            $table->foreignId('cliente_id')->constrained('clientes');
            $table->foreignId('usuario_id')->constrained('usuarios')->comment('Ejecutivo a cargo del cliente interesado');
            $table->enum('estado', ['En espera', 'Atendida', 'Cancelada'])->default('En espera');
            $table->string('nota', 255)->nullable();
            $table->foreignId('reserva_id')->nullable()->constrained('reservas')->nullOnDelete();
            $table->timestamp('atendida_en')->nullable();
            $table->timestamp('aviso_previo_en')->nullable();
            $table->timestamps();

            $table->index(['valla_id', 'estado']);
        });

        Schema::table('configuracion', function (Blueprint $table) {
            // Cuántos días antes de que termine el contrato se avisa al ejecutivo del primero en espera
            $table->unsignedSmallInteger('dias_aviso_lista_espera')->default(7)->after('dias_reserva');
        });
    }

    public function down(): void
    {
        Schema::table('configuracion', function (Blueprint $table) {
            $table->dropColumn('dias_aviso_lista_espera');
        });

        Schema::dropIfExists('lista_espera');
    }
};
