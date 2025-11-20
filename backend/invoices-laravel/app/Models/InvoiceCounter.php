<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceCounter extends Model
{
    /**
     * Tabla asociada al modelo
     */
    protected $table = 'invoice_counters';

    /**
     * Atributos que se pueden asignar masivamente
     */
    protected $fillable = [
        'prefix',
        'counter',
    ];

    /**
     * Tipos de datos para casteo
     */
    protected $casts = [
        'counter' => 'integer',
    ];

    /**
     * Obtener el próximo número de documento formateado
     * 
     * Ejemplo:
     *   FAC con counter 5 → "FAC-0000006"
     *   OT con counter 99 → "OT-0000100"
     * 
     * @return string Número formateado (PREFIX-0000XXX)
     */
    public function getNextNumber()
    {
        // Incrementar counter
        $this->counter++;
        $this->save();

        // Formatear: FAC-0000001 (7 dígitos)
        $formattedCounter = str_pad($this->counter, 7, '0', STR_PAD_LEFT);
        
        return "{$this->prefix}-{$formattedCounter}";
    }

    /**
     * Método estático para obtener el próximo número por prefijo
     * 
     * Ejemplo:
     *   InvoiceCounter::getNextNumberByPrefix('FAC') → "FAC-0000001"
     * 
     * @param string $prefix El prefijo del documento (FAC, OT, NC, ND)
     * @return string Número formateado
     * @throws \Exception Si el prefijo no existe
     */
    public static function getNextNumberByPrefix($prefix)
    {
        // Buscar el contador para este prefijo
        $counter = self::where('prefix', $prefix)->first();

        // Si no existe, lanzar excepción
        if (!$counter) {
            throw new \Exception("Invoice counter prefix '{$prefix}' not found");
        }

        // Retornar el próximo número
        return $counter->getNextNumber();
    }

    /**
     * Obtener el contador actual sin incrementar
     * (para consultas/auditoría)
     * 
     * @return string Número actual formateado
     */
    public function getCurrentNumber()
    {
        $formattedCounter = str_pad($this->counter, 7, '0', STR_PAD_LEFT);
        return "{$this->prefix}-{$formattedCounter}";
    }
}
