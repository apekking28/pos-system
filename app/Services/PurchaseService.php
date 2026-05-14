<?php

namespace App\Services;

use App\Events\PurchaseReceived;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use Illuminate\Support\Facades\DB;

class PurchaseService
{
    protected InventoryService $inventoryService;

    public function __construct(InventoryService $inventoryService)
    {
        $this->inventoryService = $inventoryService;
    }

    public function createPurchase(array $data): Purchase
    {
        return DB::transaction(function () use ($data) {
            $items = $data['items'] ?? [];
            unset($data['items']);

            // Generate purchase number
            $data['purchase_number'] = $this->generatePurchaseNumber();
            $data['purchase_date'] = now();
            $data['status'] = 'pending';

            // Calculate totals
            $subtotal = 0;
            foreach ($items as $item) {
                $product = Product::find($item['product_id']);
                $subtotal += $product->buy_price * $item['quantity'];
            }

            $data['subtotal'] = $subtotal;
            $data['discount_amount'] = $data['discount_amount'] ?? 0;
            $data['tax_amount'] = $data['tax_amount'] ?? 0;
            $data['total_price'] = $subtotal - $data['discount_amount'] + $data['tax_amount'];

            // Create purchase
            $purchase = Purchase::create($data);

            // Create purchase items
            foreach ($items as $item) {
                $product = Product::find($item['product_id']);
                
                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'buy_price' => $product->buy_price,
                    'discount_amount' => $item['discount_amount'] ?? 0,
                    'subtotal' => ($product->buy_price * $item['quantity']) - ($item['discount_amount'] ?? 0),
                ]);
            }

            return $purchase->load('purchaseItems.product');
        });
    }

    public function receivePurchase(Purchase $purchase): Purchase
    {
        return DB::transaction(function () use ($purchase) {
            if ($purchase->status === 'received') {
                return $purchase;
            }

            // Add stock for each item
            foreach ($purchase->purchaseItems as $item) {
                $this->inventoryService->stockIn(
                    $item->product,
                    $item->quantity,
                    "Purchase #{$purchase->purchase_number}",
                    $purchase
                );
            }

            // Update purchase status
            $purchase->update([
                'status' => 'received',
                'received_at' => now(),
            ]);

            // Dispatch purchase received event
            PurchaseReceived::dispatch($purchase);

            return $purchase->fresh();
        });
    }

    protected function generatePurchaseNumber(): string
    {
        $date = now()->format('Ymd');
        $prefix = "PO{$date}";
        
        $lastPurchase = Purchase::where('purchase_number', 'like', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->first();

        if ($lastPurchase) {
            $lastNumber = (int) substr($lastPurchase->purchase_number, -4);
            $newNumber = str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '0001';
        }

        return "{$prefix}{$newNumber}";
    }
}
