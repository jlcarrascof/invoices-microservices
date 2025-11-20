<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Crea tabla para mantener contadores secuenciales de facturas
     * Soporta múltiples tipos de documentos (FAC, OT, NC, ND)
     * con un consecutivo GLOBAL que NUNCA resetea
     */
    public function up(): void
    {
        Schema::create('invoice_counters', function (Blueprint $table) {
            $table->id();
            
            // Prefijo del documento (FAC, OT, NC, ND, etc)
            // FAC = Factura
            // OT = Orden de Trabajo (futuro)
            // NC = Nota de Crédito (futuro)
            // ND = Nota de Débito (futuro)
            $table->string('prefix', 10)->unique();
            
            // Contador secuencial global
            // Va aumentando de 1 en 1
            // Nunca resetea
            // Formato final: FAC-0007654321 (7 dígitos = hasta 9,999,999)
            $table->bigInteger('counter')->default(0);
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_counters');
    }
};
