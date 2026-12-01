<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            // Cliente que se maneja por medio de una agencia publicitaria: los datos que se usan son los de la agencia
            $table->boolean('via_agencia')->default(false)->after('estado');
            $table->string('agencia_nombre', 150)->nullable()->after('via_agencia');
            $table->string('agencia_cedula', 30)->nullable()->after('agencia_nombre');
            $table->string('agencia_telefono', 30)->nullable()->after('agencia_cedula');
            $table->string('agencia_correo', 150)->nullable()->after('agencia_telefono');
            $table->string('agencia_direccion', 255)->nullable()->after('agencia_correo');
            $table->string('agencia_contacto_nombre', 150)->nullable()->after('agencia_direccion');
            $table->string('agencia_contacto_telefono', 30)->nullable()->after('agencia_contacto_nombre');
        });
    }

    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->dropColumn(['via_agencia', 'agencia_nombre', 'agencia_cedula', 'agencia_telefono', 'agencia_correo', 'agencia_direccion', 'agencia_contacto_nombre', 'agencia_contacto_telefono']);
        });
    }
};
