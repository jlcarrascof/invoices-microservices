<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Actualizar columna status para que acepte:
     * - 0 (activa)
     * - 1 (anulada)
     */
    public function up(): void
    {
        // Si estás usando SQLite, necesitamos hacer cambios especiales
        // porque SQLite no permite modificar columnas directamente
        
        Schema::table('invoices', function (Blueprint $table) {
            // Cambiar el tipo de columna status a INTEGER
            $table->tinyInteger('status')->default(0)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            // Revertir a enum si es necesario
            $table->string('status')->default('draft')->change();
        });
    }
};
