<?php

namespace App\Providers;

use App\Domain\Invoices\Events\InvoiceCreated;
use App\Domain\Invoices\Events\InvoiceCancelled;
use App\Domain\Invoices\Listeners\LogToAuditListener;
use App\Domain\Invoices\Listeners\NotifyGatewayListener;
use App\Domain\Invoices\Listeners\NotifyTelegramListener;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected static $shouldDiscoverEvents = false;

    protected $listen = [
        InvoiceCreated::class => [
            LogToAuditListener::class,
            NotifyGatewayListener::class,
            NotifyTelegramListener::class,
        ],

        InvoiceCancelled::class => [
            LogToAuditListener::class,
            NotifyTelegramListener::class,
        ],
    ];
}
