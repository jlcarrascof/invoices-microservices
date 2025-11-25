<?php

namespace App\Domain\Invoices\Listeners;

use App\Events\InvoiceCreated;
use App\Events\InvoiceCancelled;
use App\Models\AuditLog;

class LogToAuditListener
{
    public function handle(InvoiceCreated|InvoiceCancelled $event): void
    {
        $action = $event instanceof InvoiceCreated ? 'created' : 'cancelled';

        AuditLog::create([
            'entity_type' => 'Invoice',
            'entity_id' => $event->invoice->id,
            'action' => $action,
            'data' => $event->invoice->toArray(),
            'ip_address' => request()->ip(),
        ]);
    }
}
