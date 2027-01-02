<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * user_id fue reemplazada por capturista_id y created_by, y la aplicación
     * ya no la llena. Se conserva como opcional para no perder datos previos.
     */
    public function up(): void
    {
        // Puede no existir en bases donde se eliminó manualmente.
        if (!Schema::hasColumn('unidad_produccion', 'user_id')) {
            return;
        }

        Schema::table('unidad_produccion', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });
    }

    /**
     * No se restaura NOT NULL: fallaría con las UP creadas sin user_id.
     */
    public function down(): void
    {
        //
    }
};
