<?php

namespace App\Listeners;

use App\Events\TransactionCompleted;
use App\Services\WhatsApp\WhatsAppService;
use Illuminate\Support\Facades\Log;

class SendTransactionWhatsApp
{
    public function __construct(
        protected WhatsAppService $whatsappService
    ) {}

    public function handle(TransactionCompleted $event): void
    {
        try {
            $this->whatsappService->sendTransactionNotification($event->transaction);
        } catch (\Exception $e) {
            Log::error('Failed to send transaction WhatsApp: ' . $e->getMessage());
        }
    }
}
