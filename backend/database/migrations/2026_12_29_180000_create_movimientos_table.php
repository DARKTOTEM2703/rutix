<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pagos', function (Blueprint $table) {
            $table->string('metodo', 20)->default('stripe');
            $table->string('referencia', 100)->nullable();
            $table->foreignId('registrado_por')->nullable()->constrained('users')->nullOnDelete();
        });

        // Ingresos y gastos ajenos a los envíos; los cobros de envíos viven en `pagos`.
        Schema::create('movimientos', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 10);
            $table->string('concepto');
            $table->string('categoria', 100);
            $table->unsignedBigInteger('monto_centavos');
            $table->date('fecha')->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos');
        Schema::table('pagos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('registrado_por');
            $table->dropColumn(['metodo', 'referencia']);
        });
    }
};
