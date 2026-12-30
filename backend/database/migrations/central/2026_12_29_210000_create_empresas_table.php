<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** El directorio de empresas vive aparte: ninguna empresa tiene permiso sobre `central`. */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('create schema if not exists central');
        if (Schema::hasTable('central.empresas')) {
            return;
        }

        Schema::create('central.empresas', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 30)->unique();
            $table->string('nombre', 100);
            $table->string('esquema', 63)->unique();
            $table->string('usuario_bd', 63)->unique();
            $table->text('clave_bd'); // cifrada
            $table->boolean('activa')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('central.empresas');
    }
};
