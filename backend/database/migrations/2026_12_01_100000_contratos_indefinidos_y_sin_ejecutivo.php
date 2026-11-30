<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contratos', function (Blueprint $table) {
            // Clientes que mantienen la valla siempre: sin plazo ni fecha de término
            $table->boolean('indefinido')->default(false)->after('estado');
        });

        Schema::table('contratos', function (Blueprint $table) {
            $table->unsignedSmallInteger('plazo_meses')->nullable()->change();
            $table->date('fecha_inicio')->nullable()->change();
            $table->date('fecha_fin')->nullable()->change();
            // El ejecutivo se puede asignar después
            $table->unsignedBigInteger('usuario_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('contratos', function (Blueprint $table) {
            $table->dropColumn('indefinido');
        });
    }
};
