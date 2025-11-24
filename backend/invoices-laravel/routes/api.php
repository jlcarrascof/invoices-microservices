<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\InvoiceController;

/**
 * ========== HEALTH CHECK ==========
 * 
 * GET /api/health
 * Verificar que el servidor está funcionando
 */
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'message' => 'Invoice Microservice is running',
        'timestamp' => now(),
    ]);
});

/**
 * ========== CUSTOMERS ENDPOINTS ==========
 * 
 * Gestión de clientes
 */
Route::prefix('/customers')->group(function () {
    // GET /api/customers
    // Obtener todas los clientes
    Route::get('/', [CustomerController::class, 'index'])->name('customers.index');

    // POST /api/customers
    // Crear cliente
    Route::post('/', [CustomerController::class, 'store'])->name('customers.store');

    // GET /api/customers/{id}
    // Obtener cliente específico
    Route::get('/{customer}', [CustomerController::class, 'show'])->name('customers.show');

    // PUT /api/customers/{id}
    // Actualizar cliente
    Route::put('/{customer}', [CustomerController::class, 'update'])->name('customers.update');

    // DELETE /api/customers/{id}
    // Eliminar cliente (soft delete)
    Route::delete('/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
});

/**
 * ========== INVOICES ENDPOINTS ==========
 * 
 * Gestión de facturas con modelo Alegra simplificado
 * - Status: 0 (activa), 1 (anulada)
 * - invoice_number: Auto-generado (FAC-0000001)
 * - NO editable, NO borrable después de crear
 * - Solo se pueden anular
 */
Route::prefix('/invoices')->group(function () {
    
    // ============ CRUD BÁSICO ============
    
    // GET /api/invoices
    // Obtener todas las facturas (activas y anuladas)
    Route::get('/', [InvoiceController::class, 'index'])->name('invoices.index');

    // POST /api/invoices
    // CREAR factura nueva
    // Con consecutivo automático + items + cálculo de totales
    Route::post('/', [InvoiceController::class, 'store'])->name('invoices.store');

    // GET /api/invoices/{id}
    // Obtener factura específica con customer e items
    Route::get('/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');

    // ============ OPERACIONES ESPECIALES ============

    // POST /api/invoices/{id}/cancel
    // ANULAR factura (status 0 → 1)
    // Única operación permitida después de crear
    Route::post('/{invoice}/cancel', [InvoiceController::class, 'cancel'])->name('invoices.cancel');

    // ← AGREGA ESTA LÍNEA AQUÍ
    Route::get('/audit/{invoiceId}', [InvoiceController::class, 'getAuditTrail'])->name('invoices.audit');

    // ============ REPORTES Y CONSULTAS ============

    // GET /api/invoices/active
    // Obtener solo facturas ACTIVAS (status = 0)
    Route::get('/status/active', [InvoiceController::class, 'getActive'])->name('invoices.active');

    // GET /api/invoices/cancelled
    // Obtener solo facturas ANULADAS (status = 1)
    Route::get('/status/cancelled', [InvoiceController::class, 'getCancelled'])->name('invoices.cancelled');

    // GET /api/invoices/by-prefix/{prefix}
    // Obtener facturas por prefijo (FAC, OT, NC, ND)
    // Útil para reportes por tipo de documento
    Route::get('/prefix/{prefix}', [InvoiceController::class, 'getByPrefix'])->name('invoices.byPrefix');
});

/**
 * ========== FALLBACK ==========
 * 
 * Si no encuentra la ruta, retorna 404 JSON
 */
Route::fallback(function () {
    return response()->json([
        'status' => 'error',
        'message' => 'Route not found',
    ], 404);
});
