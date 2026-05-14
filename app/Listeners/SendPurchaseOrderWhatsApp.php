<?php

namespace App\Listeners;

use App\Events\PurchaseReceived;
use App\Services\WhatsApp\WhatsAppService;
use Illuminate\Support\Facades\Log;

class SendPurchaseOrderWhatsApp
{
    public function __construct(
        protected WhatsAppService $whatsappService
    ) {}

    public function handle(PurchaseReceived $event): void
    {
        try {
            $this->whatsappService->sendPurchaseOrderNotification($event->purchase);
        } catch (\Exception $e) {
            Log::error('Failed to send purchase order WhatsApp: ' . $e->getMessage());
        }
    }
}
