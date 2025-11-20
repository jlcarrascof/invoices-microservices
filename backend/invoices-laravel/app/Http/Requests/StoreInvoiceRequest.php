<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInvoiceRequest extends FormRequest
{
    /**
     * Determinar si el usuario está autorizado a hacer este request
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Reglas de validación
     * 
     * Nota importante:
     * - invoice_number NO es requerido (se auto-genera)
     * - status NO es requerido (siempre es 0 - activa)
     */
    public function rules(): array
    {
        return [
            // ========== CLIENTE ==========
            'customer_id' => [
                'required',
                'integer',
                Rule::exists('customers', 'id'),
            ],

            // ========== FECHAS ==========
            'issue_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:issue_date'],

            // ========== MONEDA Y IMPUESTO ==========
            'currency' => [
                'required',
                'string',
                'size:3',
                Rule::in(['USD', 'EUR', 'COP', 'MXN', 'ARS']),
            ],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],

            // ========== NOTAS (OPCIONAL) ==========
            'notes' => ['nullable', 'string', 'max:500'],

            // ========== ITEMS ==========
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0.01'],
        ];
    }

    /**
     * Mensajes personalizados
     */
    public function messages(): array
    {
        return [
            'customer_id.required' => 'Customer ID is required',
            'customer_id.exists' => 'The selected customer does not exist',

            'issue_date.required' => 'Issue date is required',
            'issue_date.date' => 'Issue date must be a valid date',

            'due_date.required' => 'Due date is required',
            'due_date.date' => 'Due date must be a valid date',
            'due_date.after_or_equal' => 'Due date must be after or equal to issue date',

            'currency.required' => 'Currency is required',
            'currency.in' => 'Currency must be one of: USD, EUR, COP, MXN, ARS',

            'tax_rate.required' => 'Tax rate is required',
            'tax_rate.numeric' => 'Tax rate must be a number',
            'tax_rate.min' => 'Tax rate cannot be less than 0',
            'tax_rate.max' => 'Tax rate cannot be greater than 100',

            'items.required' => 'At least one item is required',
            'items.array' => 'Items must be an array',
            'items.min' => 'At least one item is required',

            'items.*.description.required' => 'Item description is required',
            'items.*.description.max' => 'Item description cannot exceed 255 characters',

            'items.*.quantity.required' => 'Item quantity is required',
            'items.*.quantity.integer' => 'Item quantity must be an integer',
            'items.*.quantity.min' => 'Item quantity must be at least 1',

            'items.*.unit_price.required' => 'Item unit price is required',
            'items.*.unit_price.numeric' => 'Item unit price must be a number',
            'items.*.unit_price.min' => 'Item unit price must be at least 0.01',
        ];
    }
}
