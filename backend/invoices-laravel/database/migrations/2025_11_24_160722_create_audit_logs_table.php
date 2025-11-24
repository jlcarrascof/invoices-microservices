<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            
            // Tipo de entidad
            $table->string('entity_type');  // 'Invoice', 'Customer'
            
            // ID de la entidad
            $table->unsignedBigInteger('entity_id');
            
            // Acción realizada
            $table->string('action');  // 'created', 'cancelled', 'viewed'
            
            // Datos JSON de la acción
            $table->json('data')->nullable();
            
            // Usuario que realizó la acción
            $table->unsignedBigInteger('user_id')->nullable();
            
            // IP del cliente
            $table->string('ip_address')->nullable();
            
            // Timestamps
            $table->timestamps();
            
            // Índices
            $table->index(['entity_type', 'entity_id']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
