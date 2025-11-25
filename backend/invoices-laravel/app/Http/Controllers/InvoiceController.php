<?php

namespace App\Http\Controllers;

use App\Domain\Invoices\Events\InvoiceCreated;      
use App\Domain\Invoices\Events\InvoiceCancelled;    
use App\Models\Invoice;
use App\Models\InvoiceCounter;
use App\Models\InvoiceItem;
use App\Http\Requests\StoreInvoiceRequest;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    /**
     * GET /api/invoices
     * 
     * Obtener TODAS las facturas (activas y anuladas)
     * Con relaciones: customer e items
     */
    public function index()
    {
        try {
            $invoices = Invoice::with(['customer', 'items'])->get();

            return response()->json([
                'status' => 'success',
                'data' => $invoices,
                'count' => $invoices->count(),
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /api/invoices/{id}
     * 
     * Obtener una factura específica
     * Con relaciones: customer e items
     */
    public function show(Invoice $invoice)
    {
        try {
            $invoice->load(['customer', 'items']);

            return response()->json([
                'status' => 'success',
                'data' => $invoice,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * POST /api/invoices
     * 
     * CREAR una factura NUEVA
     * 
     * Flujo:
     * 1. Obtener próximo número de InvoiceCounter
     * 2. Crear Invoice (maestro)
     * 3. Crear InvoiceItems (detalles)
     * 4. Calcular totales
     * 5. Retornar 201 Created
     */
    public function store(StoreInvoiceRequest $request)
    {
        try {
            // =========== PASO 1: Obtener próximo consecutivo ===========
            $invoiceNumber = InvoiceCounter::getNextNumberByPrefix('FAC');

            // =========== PASO 2: Crear factura (MAESTRO) ===========
            $invoice = Invoice::create([
                'customer_id' => $request->customer_id,
                'invoice_number' => $invoiceNumber,  // ← Auto-asignado
                'status' => 0,  // ← Siempre comienza activa
                'issue_date' => $request->issue_date,
                'due_date' => $request->due_date,
                'currency' => $request->currency,
                'tax_rate' => $request->tax_rate,
                'notes' => $request->notes ?? null,
            ]);

            // =========== PASO 3: Crear items (DETALLES) ===========
            if ($request->has('items') && is_array($request->items)) {
                foreach ($request->items as $item) {
                    InvoiceItem::create([
                        'invoice_id' => $invoice->id,
                        'description' => $item['description'],
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['unit_price'],
                        'line_total' => $item['quantity'] * $item['unit_price'],
                    ]);
                }
            }

            // =========== PASO 4: Calcular totales ===========
            $invoice->calculateTotals();
            $invoice->save();
            InvoiceCreated::dispatch($invoice);

            // =========== PASO 5: Cargar relaciones y retornar ===========
            $invoice->load(['customer', 'items']);

            return response()->json([
                'status' => 'success',
                'message' => "Invoice {$invoiceNumber} created successfully",
                'invoice_number' => $invoiceNumber,
                'data' => $invoice,
            ], 201);  // ← 201 Created

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * POST /api/invoices/{id}/cancel
     * 
     * ANULAR una factura
     * 
     * Cambiar status de 0 (activa) a 1 (anulada)
     * 
     * Validaciones:
     * - La factura debe existir
     * - La factura debe estar activa
     * - Los items quedan en BD (auditoría)
     */
    public function cancel(Invoice $invoice)
    {
        try {
            // Validación: debe estar activa
            if ($invoice->isCancelled()) {
                return response()->json([
                    'status' => 'error',
                    'message' => "Invoice {$invoice->invoice_number} is already cancelled",
                ], 422);
            }

            // Anular factura
            $invoice->cancel();

            // ← ¡¡¡AQUÍ DISPARAMOS EL EVENTO!!!
            InvoiceCancelled::dispatch($invoice);            

            // Recargar relaciones
            $invoice->load(['customer', 'items']);

            return response()->json([
                'status' => 'success',
                'message' => "Invoice {$invoice->invoice_number} cancelled successfully",
                'data' => $invoice,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /api/invoices/by-prefix/FAC
     * 
     * Obtener todas las facturas por prefijo
     * Útil para reportes por tipo de documento
     */
    public function getByPrefix($prefix)
    {
        try {
            $invoices = Invoice::byPrefix($prefix)->with(['customer', 'items'])->get();

            return response()->json([
                'status' => 'success',
                'prefix' => $prefix,
                'data' => $invoices,
                'count' => $invoices->count(),
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /api/invoices/active
     * 
     * Obtener solo facturas ACTIVAS (status = 0)
     */
    public function getActive()
    {
        try {
            $invoices = Invoice::active()->with(['customer', 'items'])->get();

            return response()->json([
                'status' => 'success',
                'data' => $invoices,
                'count' => $invoices->count(),
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /api/invoices/cancelled
     * 
     * Obtener solo facturas ANULADAS (status = 1)
     */
    public function getCancelled()
    {
        try {
            $invoices = Invoice::cancelled()->with(['customer', 'items'])->get();

            return response()->json([
                'status' => 'success',
                'data' => $invoices,
                'count' => $invoices->count(),
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /api/invoices/audit/{invoiceId}
     * Obtener historial de auditoría completo de una factura
     */
    public function getAuditTrail($invoiceId)
    {
        try {
            $auditLogs = \App\Models\AuditLog::where('entity_type', 'Invoice')
                ->where('entity_id', $invoiceId)
                ->orderBy('created_at', 'desc')
                ->get();

            if ($auditLogs->isEmpty()) {
                return response()->json([
                    'status' => 'success',
                    'invoice_id' => $invoiceId,
                    'message' => 'No audit logs found for this invoice',
                    'data' => [],
                    'count' => 0,
                ], 200);
            }

            return response()->json([
                'status' => 'success',
                'invoice_id' => $invoiceId,
                'data' => $auditLogs,
                'count' => $auditLogs->count(),
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

}
