<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('repartidores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('estado', 20)->default('pendiente')->index();
            $table->string('telefono', 20)->nullable();
            $table->string('vehiculo', 50)->nullable();
            $table->string('placa', 20)->nullable();
            $table->timestamps();
        });

        Schema::create('envios', function (Blueprint $table) {
            $table->id();
            $table->string('numero_rastreo', 20)->unique();
            $table->foreignId('cliente_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('repartidor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('asignado_en')->nullable();

            $table->string('contacto_nombre');
            $table->string('contacto_email');
            $table->string('contacto_telefono', 20);
            $table->text('origen');
            $table->text('destino');
            $table->text('descripcion')->nullable();
            $table->text('notas')->nullable();
            $table->date('fecha_entrega')->nullable();

            $table->string('tipo_paquete', 30);
            $table->decimal('peso_kg', 10, 2);
            $table->decimal('distancia_km', 10, 2)->nullable();
            $table->unsignedBigInteger('valor_declarado_centavos')->default(0);
            $table->boolean('asegurado')->default(false);
            $table->boolean('urgente')->default(false);
            $table->string('imagen')->nullable();

            $table->unsignedBigInteger('costo_centavos');
            $table->string('estado', 30)->default('procesando');
            $table->string('estado_pago', 20)->default('pendiente')->index();
            $table->timestamp('pagado_en')->nullable();

            $table->string('pin_hash')->nullable();
            $table->unsignedTinyInteger('pin_intentos')->default(0);
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->timestamps();

            $table->index(['estado', 'created_at']);
            $table->index(['cliente_id', 'created_at']);
            $table->index(['repartidor_id', 'estado']);
        });

        Schema::create('eventos_envio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('envio_id')->constrained('envios')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('estado', 30);
            $table->text('nota')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['envio_id', 'created_at']);
        });

        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('envio_id')->constrained('envios')->restrictOnDelete();
            $table->string('sesion_externa')->unique();
            $table->unsignedBigInteger('monto_centavos');
            $table->char('moneda', 3)->default('mxn');
            $table->string('estado', 20)->default('pendiente')->index();
            $table->timestamp('pagado_en')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos');
        Schema::dropIfExists('eventos_envio');
        Schema::dropIfExists('envios');
        Schema::dropIfExists('repartidores');
    }
};
