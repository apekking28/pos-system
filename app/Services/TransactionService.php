<?php

namespace App\Services;

use App\Events\TransactionCompleted;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidTransactionDataException;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Services\InventoryService;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TransactionService
{
    protected InventoryService $inventoryService;

    public function __construct(InventoryService $inventoryService)
    {
        $this->inventoryService = $inventoryService;
    }

    public function createTransaction(array $data): Transaction
    {
        try {
            return DB::transaction(function () use ($data) {
                $items = $data['items'] ?? [];
                
                if (empty($items)) {
                    throw new InvalidTransactionDataException('Transaction must have at least one item');
                }

                unset($data['items']);

                // Generate transaction number
                $data['transaction_number'] = $this->generateTransactionNumber();
                $data['transaction_date'] = now();

                // Calculate totals and validate stock
                $subtotal = 0;
                foreach ($items as $item) {
                    $product = Product::find($item['product_id']);
                    
                    if (!$product) {
                        throw new InvalidTransactionDataException("Product with ID {$item['product_id']} not found");
                    }

                    if ($product->stock < $item['quantity']) {
                        throw new InsufficientStockException(
                            "Insufficient stock for product {$product->name}. Available: {$product->stock}, Requested: {$item['quantity']}"
                        );
                    }

                    $subtotal += $product->sell_price * $item['quantity'];
                }

                $data['subtotal'] = $subtotal;
                $data['discount_amount'] = $data['discount_amount'] ?? 0;
                $data['tax_amount'] = $data['tax_amount'] ?? 0;
                $data['total_price'] = $subtotal - $data['discount_amount'] + $data['tax_amount'];
                $data['paid_amount'] = $data['paid_amount'] ?? $data['total_price'];
                $data['change_amount'] = $data['paid_amount'] - $data['total_price'];
                $data['status'] = 'completed';

                // Create transaction
                $transaction = Transaction::create($data);

                // Create transaction items and update stock
                foreach ($items as $item) {
                    $product = Product::find($item['product_id']);
                    
                    $transactionItem = TransactionItem::create([
                        'transaction_id' => $transaction->id,
                        'product_id' => $product->id,
                        'quantity' => $item['quantity'],
                        'price' => $product->sell_price,
                        'discount_amount' => $item['discount_amount'] ?? 0,
                        'subtotal' => ($product->sell_price * $item['quantity']) - ($item['discount_amount'] ?? 0),
                    ]);

                    // Reduce stock
                    $this->inventoryService->stockOut(
                        $product, 
                        $item['quantity'], 
                        "Transaction #{$transaction->transaction_number}",
                        $transaction
                    );
                }

                // Add points to customer if member
                if ($transaction->customer && $transaction->customer->is_member) {
                    $points = (int) ($transaction->total_price / 1000); // 1 point per 1000
                    $transaction->customer->addPoints($points);
                }

                // Dispatch transaction completed event
                TransactionCompleted::dispatch($transaction);

                Log::info("Transaction created successfully", [
                    'transaction_number' => $transaction->transaction_number,
                    'total_price' => $transaction->total_price,
                    'user_id' => auth()->id()
                ]);

                return $transaction->load('transactionItems.product');
            });
        } catch (Exception $e) {
            Log::error("Failed to create transaction", [
                'error' => $e->getMessage(),
                'data' => $data,
                'user_id' => auth()->id()
            ]);
            throw $e;
        }
    }

    protected function generateTransactionNumber(): string
    {
        $date = now()->format('Ymd');
        $prefix = "TRX{$date}";
        
        $lastTransaction = Transaction::where('transaction_number', 'like', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->first();

        if ($lastTransaction) {
            $lastNumber = (int) substr($lastTransaction->transaction_number, -4);
            $newNumber = str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '0001';
        }

        return "{$prefix}{$newNumber}";
    }

    public function cancelTransaction(Transaction $transaction): bool
    {
        try {
            return DB::transaction(function () use ($transaction) {
                if ($transaction->status === 'cancelled') {
                    throw new InvalidTransactionDataException('Transaction is already cancelled');
                }

                // Restore stock
                foreach ($transaction->transactionItems as $item) {
                    $this->inventoryService->stockIn(
                        $item->product,
                        $item->quantity,
                        "Cancelled transaction #{$transaction->transaction_number}",
                        $transaction
                    );
                }

                // Deduct points from customer if member
                if ($transaction->customer && $transaction->customer->is_member) {
                    $points = (int) ($transaction->total_price / 1000);
                    $transaction->customer->deductPoints($points);
                }

                $result = $transaction->update(['status' => 'cancelled']);

                Log::info("Transaction cancelled successfully", [
                    'transaction_number' => $transaction->transaction_number,
                    'user_id' => auth()->id()
                ]);

                return $result;
            });
        } catch (Exception $e) {
            Log::error("Failed to cancel transaction", [
                'error' => $e->getMessage(),
                'transaction_id' => $transaction->id,
                'user_id' => auth()->id()
            ]);
            throw $e;
        }
    }
}
