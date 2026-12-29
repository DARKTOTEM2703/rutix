<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expedientes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repartidor_id')->unique()->constrained('repartidores')->cascadeOnDelete();
            $table->date('fecha_nacimiento');
            $table->string('tipo_licencia', 20);
            $table->text('num_licencia'); // cifrado
            $table->date('licencia_vence')->index();
            $table->unsignedSmallInteger('anos_experiencia');
            $table->string('tipo_vehiculo', 30);
            $table->decimal('capacidad_toneladas', 5, 2);
            $table->boolean('conocimiento_rutas')->default(false);
            $table->boolean('certificacion_carga')->default(false);
            $table->boolean('certificacion_medica')->default(false);
            $table->boolean('carta_no_antecedentes')->default(false);
            $table->string('foto');
            $table->string('identificacion');
            $table->string('licencia');
            $table->timestamp('consentimiento_en');
            $table->timestamp('enviado_en');
            $table->timestamp('revisado_en')->nullable();
            $table->foreignId('revisado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->string('motivo_devolucion', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expedientes');
    }
};
