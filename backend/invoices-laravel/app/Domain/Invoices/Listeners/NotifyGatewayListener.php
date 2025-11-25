<?php

namespace App\Domain\Invoices\Listeners;

use App\Domain\Invoices\Events\InvoiceCreated;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NotifyGatewayListener
{
    public function handle(InvoiceCreated $event): void
    {
        try {
            $gatewayUrl = env('PAYMENT_GATEWAY_WEBHOOK_URL');
            
            if (!$gatewayUrl) {
                Log::warning('Payment gateway URL not configured');
                return;
            }

            Http::withHeaders([
                'X-API-Key' => env('PAYMENT_GATEWAY_API_KEY'),
                'X-Timestamp' => now()->timestamp,
            ])->post($gatewayUrl, [
                'invoice_number' => $event->invoice->invoice_number,
                'amount' => $event->invoice->total_amount,
                'currency' => $event->invoice->currency,
                'customer_email' => $event->invoice->customer->email,
                'customer_name' => $event->invoice->customer->name,
                'status' => 'pending_payment',
                'created_at' => $event->invoice->created_at,
            ]);

            Log::info("Invoice {$event->invoice->invoice_number} notified to gateway");

        } catch (\Exception $e) {
            Log::error("Failed to notify gateway: {$e->getMessage()}");
        }
    }
}
