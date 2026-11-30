<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            // Persona de contacto en la empresa cliente y su número directo
            $table->string('contacto_nombre', 150)->nullable()->after('direccion');
            $table->string('contacto_telefono', 30)->nullable()->after('contacto_nombre');
        });
    }

    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->dropColumn(['contacto_nombre', 'contacto_telefono']);
        });
    }
};
