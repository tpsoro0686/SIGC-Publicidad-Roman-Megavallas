<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            // Administradores o dueños que también venden: pueden recibir contratos como ejecutivos
            $table->boolean('tambien_ejecutivo')->default(false)->after('turno_portal');
        });
    }

    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropColumn('tambien_ejecutivo');
        });
    }
};
