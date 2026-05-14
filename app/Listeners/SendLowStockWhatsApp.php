<?php

namespace App\Listeners;

use App\Events\StockLow;
use App\Services\WhatsApp\WhatsAppService;
use Illuminate\Support\Facades\Log;

class SendLowStockWhatsApp
{
    public function __construct(
        protected WhatsAppService $whatsappService
    ) {}

    public function handle(StockLow $event): void
    {
        try {
            $this->whatsappService->sendLowStockAlert($event->product);
        } catch (\Exception $e) {
            Log::error('Failed to send low stock WhatsApp: ' . $e->getMessage());
        }
    }
}
