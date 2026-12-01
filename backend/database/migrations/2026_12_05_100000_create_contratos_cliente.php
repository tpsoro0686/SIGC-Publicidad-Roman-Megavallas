<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Un contrato por cliente; cada valla del cliente es una línea de ese contrato (con sus propias fechas)
        Schema::create('contratos_cliente', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->unique()->constrained('clientes');
            $table->string('codigo', 20)->nullable()->unique();
            $table->timestamps();
        });

        Schema::table('contratos', function (Blueprint $table) {
            $table->foreignId('contrato_cliente_id')->nullable()->after('cliente_id')->constrained('contratos_cliente')->nullOnDelete();
        });

        // Los contratos que ya existen se agrupan por cliente
        $clientes = DB::table('contratos')->select('cliente_id')->distinct()->orderBy('cliente_id')->pluck('cliente_id');

        foreach ($clientes as $clienteId) {

            $id = DB::table('contratos_cliente')->insertGetId(['cliente_id' => $clienteId, 'created_at' => now(), 'updated_at' => now()]);

            DB::table('contratos_cliente')->where('id', $id)->update(['codigo' => sprintf('CC-%04d', $id)]);

            DB::table('contratos')->where('cliente_id', $clienteId)->update(['contrato_cliente_id' => $id]);

        }
    }

    public function down(): void
    {
        Schema::table('contratos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('contrato_cliente_id');
        });

        Schema::dropIfExists('contratos_cliente');
    }
};
