<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Los avisos se calculan al momento con los datos del sistema; aquí solo se guarda cuáles ya leyó cada usuario.
        Schema::create('avisos_leidos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->string('clave', 120);
            $table->timestamps();

            $table->unique(['usuario_id', 'clave']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avisos_leidos');
    }
};
