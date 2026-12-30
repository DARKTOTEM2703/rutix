<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('central.empresas', function (Blueprint $table) {
            $table->string('correo', 255)->nullable(); // a donde responden sus clientes
            $table->string('logo')->nullable();
            $table->json('tarifas')->nullable(); // null: las de config/envios.php
        });
    }

    public function down(): void
    {
        Schema::table('central.empresas', fn (Blueprint $table) => $table->dropColumn(['correo', 'logo', 'tarifas']));
    }
};
