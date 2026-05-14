<?php

namespace App\Services\WhatsApp;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    protected string $provider;
    protected array $config;

    public function __construct()
    {
        $this->provider = config('services.whatsapp.provider', 'fonnte');
        $this->config = config("services.whatsapp.providers.{$this->provider}", []);
    }

    public function send(string $phoneNumber, string $message): bool
    {
        try {
            $phoneNumber = $this->formatPhoneNumber($phoneNumber);

            switch ($this->provider) {
                case 'fonnte':
                    return $this->sendViaFonnte($phoneNumber, $message);
                case 'wablas':
                    return $this->sendViaWablas($phoneNumber, $message);
                case 'meta':
                    return $this->sendViaMeta($phoneNumber, $message);
                default:
                    Log::error("Unknown WhatsApp provider: {$this->provider}");
                    return false;
            }
        } catch (\Exception $e) {
            Log::error("WhatsApp send failed: " . $e->getMessage());
            return false;
        }
    }

    protected function formatPhoneNumber(string $phone): string
    {
        // Remove all non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Add country code if not present (assuming Indonesia +62)
        if (!str_starts_with($phone, '62')) {
            if (str_starts_with($phone, '0')) {
                $phone = '62' . substr($phone, 1);
            }
        }
        
        return $phone;
    }

    protected function sendViaFonnte(string $phone, string $message): bool
    {
        $response = Http::withHeaders([
            'Authorization' => $this->config['token'],
        ])->asForm()->post('https://api.fonnte.com/send', [
            'target' => $phone,
            'message' => $message,
        ]);

        return $response->successful();
    }

    protected function sendViaWablas(string $phone, string $message): bool
    {
        $response = Http::withHeaders([
            'Authorization' => $this->config['token'],
        ])->post('https://solo.wablas.com/api/send-message', [
            'phone' => $phone,
            'message' => $message,
        ]);

        return $response->successful();
    }

    protected function sendViaMeta(string $phone, string $message): bool
    {
        $response = Http::withHeaders([
            'Authorization' => "Bearer {$this->config['token']}",
        ])->post("https://graph.facebook.com/v17.0/{$this->config['phone_number_id']}/messages", [
            'messaging_product' => 'whatsapp',
            'to' => $phone,
            'type' => 'text',
            'text' => [
                'body' => $message,
            ],
        ]);

        return $response->successful();
    }

    public function sendTransactionNotification($transaction): bool
    {
        $message = $this->formatTransactionMessage($transaction);
        $phone = $transaction->customer?->phone;

        if (!$phone) {
            return false;
        }

        return $this->send($phone, $message);
    }

    protected function formatTransactionMessage($transaction): string
    {
        $message = "📱 *TRANSACTION RECEIPT*\n\n";
        $message .= "No: {$transaction->transaction_number}\n";
        $message .= "Date: {$transaction->transaction_date->format('Y-m-d H:i')}\n\n";

        foreach ($transaction->transactionItems as $item) {
            $message .= "{$item->product->name} x{$item->quantity}\n";
            $message .= "   " . number_format($item->subtotal, 0, ',', '.') . "\n";
        }

        $message .= "\n";
        $message .= "Subtotal: " . number_format($transaction->subtotal, 0, ',', '.') . "\n";
        $message .= "Discount: " . number_format($transaction->discount_amount, 0, ',', '.') . "\n";
        $message .= "Total: *" . number_format($transaction->total_price, 0, ',', '.') . "*\n\n";
        $message .= "Payment: {$transaction->payment_method}\n";
        $message .= "Paid: " . number_format($transaction->paid_amount, 0, ',', '.') . "\n";
        $message .= "Change: " . number_format($transaction->change_amount, 0, ',', '.') . "\n\n";
        $message .= "Thank you for shopping! 🙏";

        return $message;
    }

    public function sendLowStockAlert($product): bool
    {
        $ownerPhone = config('services.whatsapp.owner_phone');
        if (!$ownerPhone) {
            return false;
        }

        $message = "⚠️ *LOW STOCK ALERT*\n\n";
        $message .= "Product: {$product->name}\n";
        $message .= "Current Stock: {$product->stock}\n";
        $message .= "Min Stock: {$product->min_stock}\n";
        $message .= "SKU: {$product->sku}\n\n";
        $message .= "Please restock soon!";

        return $this->send($ownerPhone, $message);
    }

    public function sendPurchaseOrderNotification($purchase): bool
    {
        $supplierPhone = $purchase->supplier?->phone;
        if (!$supplierPhone) {
            return false;
        }

        $message = "📦 *PURCHASE ORDER*\n\n";
        $message .= "PO Number: {$purchase->purchase_number}\n";
        $message .= "Date: {$purchase->purchase_date->format('Y-m-d')}\n\n";

        foreach ($purchase->purchaseItems as $item) {
            $message .= "{$item->product->name} x{$item->quantity}\n";
        }

        $message .= "\nTotal: *" . number_format($purchase->total_price, 0, ',', '.') . "*\n\n";
        $message .= "Please process this order.";

        return $this->send($supplierPhone, $message);
    }

    public function sendDailySalesReport($sales, $totalRevenue): bool
    {
        $ownerPhone = config('services.whatsapp.owner_phone');
        if (!$ownerPhone) {
            return false;
        }

        $message = "📊 *DAILY SALES REPORT*\n\n";
        $message .= "Date: " . now()->format('Y-m-d') . "\n";
        $message .= "Total Transactions: {$sales['count']}\n";
        $message .= "Total Revenue: *" . number_format($totalRevenue, 0, ',', '.') . "*\n\n";
        
        if ($sales['top_products']) {
            $message .= "Top Products:\n";
            foreach ($sales['top_products'] as $index => $product) {
                $message .= ($index + 1) . ". {$product['name']} - {$product['total']} sold\n";
            }
        }

        return $this->send($ownerPhone, $message);
    }
}
