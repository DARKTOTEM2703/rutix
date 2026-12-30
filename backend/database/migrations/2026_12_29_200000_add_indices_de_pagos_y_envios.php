<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Postgres no indexa las llaves foráneas por sí solo. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pagos', function (Blueprint $table) {
            $table->index('envio_id');
            $table->index('pagado_en');
        });
        Schema::table('envios', function (Blueprint $table) {
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('envios', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
        });
        Schema::table('pagos', function (Blueprint $table) {
            $table->dropIndex(['envio_id']);
            $table->dropIndex(['pagado_en']);
        });
    }
};
