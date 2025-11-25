<?php

namespace App\Domain\Invoices\Listeners;

use App\Domain\Invoices\Events\InvoiceCreated;
use App\Domain\Invoices\Events\InvoiceCancelled;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NotifyTelegramListener
{
    public function handle(InvoiceCreated|InvoiceCancelled $event): void
    {
        try {
            $telegramBotToken = env('TELEGRAM_BOT_TOKEN');
            $telegramChatId = env('TELEGRAM_CHAT_ID');

            if (!$telegramBotToken || !$telegramChatId) {
                Log::warning('Telegram credentials not configured');
                return;
            }

            $message = match ($event) {
                InvoiceCreated::class => sprintf(
                    "✅ *Factura Creada*\n\n" .
                    "Número: `%s`\n" .
                    "Cliente: %s\n" .
                    "Monto: \$%s %s\n" .
                    "Fecha: %s",
                    $event->invoice->invoice_number,
                    $event->invoice->customer->name,
                    number_format($event->invoice->total_amount, 2),
                    $event->invoice->currency,
                    $event->invoice->created_at->format('Y-m-d H:i:s')
                ),
                InvoiceCancelled::class => sprintf(
                    "❌ *Factura Anulada*\n\n" .
                    "Número: `%s`\n" .
                    "Cliente: %s\n" .
                    "Fecha: %s",
                    $event->invoice->invoice_number,
                    $event->invoice->customer->name,
                    $event->invoice->updated_at->format('Y-m-d H:i:s')
                ),
            };

            Http::post("https://api.telegram.org/bot{$telegramBotToken}/sendMessage", [
                'chat_id' => $telegramChatId,
                'text' => $message,
                'parse_mode' => 'Markdown',
            ]);

            Log::info("Telegram notification sent for {$event->invoice->invoice_number}");

        } catch (\Exception $e) {
            Log::error("Failed to send Telegram notification: {$e->getMessage()}");
        }
    }
}
