<?php

namespace App\Providers;

use App\Events\PurchaseReceived;
use App\Events\StockLow;
use App\Events\TransactionCompleted;
use App\Listeners\SendLowStockWhatsApp;
use App\Listeners\SendPurchaseOrderWhatsApp;
use App\Listeners\SendTransactionWhatsApp;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
        TransactionCompleted::class => [
            SendTransactionWhatsApp::class,
        ],
        StockLow::class => [
            SendLowStockWhatsApp::class,
        ],
        PurchaseReceived::class => [
            SendPurchaseOrderWhatsApp::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
