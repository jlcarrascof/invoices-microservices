<?php

namespace App\Providers;

use App\Events\InvoiceCreated;
use App\Events\InvoiceCancelled;
use App\Listeners\LogToAuditListener;
use App\Listeners\NotifyGatewayListener;
use App\Listeners\NotifyTelegramListener;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * Disable automatic listener discovery.
     */
    protected static $shouldDiscoverEvents = false;

    /**
     * The event listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        InvoiceCreated::class => [
            LogToAuditListener::class . '@handle',
            NotifyGatewayListener::class . '@handle',
            NotifyTelegramListener::class . '@handle',
        ],

        InvoiceCancelled::class => [
            LogToAuditListener::class . '@handle',
            NotifyTelegramListener::class . '@handle',
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        //
    }
}
