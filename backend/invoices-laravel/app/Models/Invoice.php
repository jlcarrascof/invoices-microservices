<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class Invoice extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_id',
        'invoice_number',
        'status',
        'issue_date',
        'due_date',
        'subtotal',
        'tax_amount',
        'total_amount',
        'currency',
        'tax_rate',
        'notes',
    ];

    protected $casts = [
        'issue_date' => 'datetime',
        'due_date' => 'datetime',
        'status' => 'integer',
        'subtotal' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'tax_rate' => 'decimal:2',
    ];

    // ================== RELACIONES ==================

    /**
     * Relación con Customer (Muchos a Uno)
     * Una factura pertenece a un cliente
     */
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Relación con InvoiceItem (Uno a Muchos)
     * Una factura tiene muchos items
     */
    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    // ================== MUTADORES / ACCESSORS ==================

    /**
     * MUTADOR: Cuando se asigna invoice_number
     * Valida que siga formato FAC-0000001
     */
    public function setInvoiceNumberAttribute($value)
    {
        // Validar formato: FAC-0000001, OT-0000001, etc
        if (!preg_match('/^[A-Z]{2,4}-\d{7}$/', $value)) {
            throw new \Exception(
                "Invoice number must match format (e.g., FAC-0000001). Got: {$value}"
            );
        }

        $this->attributes['invoice_number'] = $value;
    }

    /**
     * MUTADOR: Cuando se asigna status
     * Valida que sea 0 (activa) o 1 (anulada)
     */
    public function setStatusAttribute($value)
    {
        if ($value !== 0 && $value !== 1) {
            throw new \Exception(
                "Invoice status must be 0 (active) or 1 (cancelled). Got: {$value}"
            );
        }

        $this->attributes['status'] = $value;
    }

    // ================== MÉTODOS DE ESTADO ==================

    /**
     * Verificar si la factura está ACTIVA
     * 
     * @return bool
     */
    public function isActive()
    {
        return $this->status === 0;
    }

    /**
     * Verificar si la factura está ANULADA
     * 
     * @return bool
     */
    public function isCancelled()
    {
        return $this->status === 1;
    }

    /**
     * ANULAR factura
     * Cambiar status de 0 (activa) a 1 (anulada)
     * 
     * Una vez creada, solo se puede anular
     * NO se puede editar
     * 
     * @throws \Exception Si ya está anulada
     * @return bool
     */
    public function cancel()
    {
        // Validación: Solo se puede anular si está activa
        if ($this->isCancelled()) {
            throw new \Exception(
                "Invoice {$this->invoice_number} is already cancelled"
            );
        }

        // Cambiar status a 1 (anulada)
        $this->status = 1;
        $this->save();

        return true;
    }

    /**
     * CALCULAR TOTALES automáticamente
     * Se ejecuta ANTES de guardar en BD
     * 
     * Suma todos los items y calcula:
     * - Subtotal (suma de líneas)
     * - Tax amount (subtotal * tax_rate / 100)
     * - Total amount (subtotal + tax)
     * 
     * @return void
     */
    public function calculateTotals()
    {
        // Sumar los totales de todos los items
        $subtotal = $this->items()->sum('line_total');

        // Calcular impuesto
        $taxRate = $this->tax_rate ?? 0;
        $taxAmount = ($subtotal * $taxRate) / 100;

        // Asignar valores
        $this->subtotal = $subtotal;
        $this->tax_amount = $taxAmount;
        $this->total_amount = $subtotal + $taxAmount;
    }

    /**
     * VERIFICAR si la factura puede ser EDITADA
     * En este modelo: NUNCA se puede editar después de crear
     * 
     * @return bool
     */
    public function isEditable()
    {
        // Las facturas NO son editables (solo creables y anulables)
        return false;
    }

    /**
     * PREVENIR ACTUALIZACIÓN después de crear
     * 
     * Si intentan hacer UPDATE, lanza excepción
     * 
     * @throws \Exception
     */
    public function update(array $attributes = [], array $options = [])
    {
        throw new \Exception(
            "Invoices cannot be edited after creation. " .
            "If you need to correct data, cancel this invoice and create a new one."
        );
    }

    /**
     * PREVENIR BORRADO
     * 
     * Las facturas NUNCA se borran (auditoría)
     * 
     * @throws \Exception
     */
    public function delete()
    {
        throw new \Exception(
            "Invoices cannot be deleted. " .
            "To remove an invoice, use cancel() method instead."
        );
    }

    // ================== SCOPES (Consultas comunes) ==================

    /**
     * SCOPE: Obtener solo facturas ACTIVAS
     * 
     * Uso: Invoice::active()->get()
     */
    public function scopeActive($query)
    {
        return $query->where('status', 0);
    }

    /**
     * SCOPE: Obtener solo facturas ANULADAS
     * 
     * Uso: Invoice::cancelled()->get()
     */
    public function scopeCancelled($query)
    {
        return $query->where('status', 1);
    }

    /**
     * SCOPE: Obtener por prefijo de número
     * 
     * Uso: Invoice::byPrefix('FAC')->get()
     */
    public function scopeByPrefix($query, $prefix)
    {
        return $query->where('invoice_number', 'LIKE', $prefix . '-%');
    }
}
