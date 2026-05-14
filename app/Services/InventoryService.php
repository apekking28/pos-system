<?php

namespace App\Services;

use App\Events\StockLow;
use App\Exceptions\InsufficientStockException;
use App\Models\Product;
use App\Models\StockMovement;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InventoryService
{
    public function recordStockMovement(Product $product, string $type, int $quantity, string $description, $reference = null): StockMovement
    {
        try {
            return DB::transaction(function () use ($product, $type, $quantity, $description, $reference) {
                $stockBefore = $product->stock;
                $stockAfter = $stockBefore;

                switch ($type) {
                    case 'in':
                        $stockAfter += $quantity;
                        break;
                    case 'out':
                        if ($stockBefore < $quantity) {
                            throw new InsufficientStockException(
                                "Insufficient stock for product {$product->name}. Available: {$stockBefore}, Requested: {$quantity}",
                                $product,
                                $quantity,
                                $stockBefore
                            );
                        }
                        $stockAfter -= $quantity;
                        break;
                    case 'adjustment':
                    case 'opname':
                        $stockAfter = $quantity;
                        break;
                }

                // Update product stock
                $product->update(['stock' => $stockAfter]);

                // Create stock movement record
                $movement = new StockMovement([
                    'product_id' => $product->id,
                    'user_id' => auth()->id(),
                    'type' => $type,
                    'quantity' => $quantity,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                    'description' => $description,
                    'movement_date' => now(),
                ]);

                if ($reference) {
                    $movement->reference_type = get_class($reference);
                    $movement->reference_id = $reference->id;
                }

                $movement->save();

                // Check for low stock and dispatch event
                if ($product->isLowStock()) {
                    StockLow::dispatch($product);
                }

                Log::info("Stock movement recorded", [
                    'product_id' => $product->id,
                    'type' => $type,
                    'quantity' => $quantity,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                    'user_id' => auth()->id()
                ]);

                return $movement;
            });
        } catch (Exception $e) {
            Log::error("Failed to record stock movement", [
                'error' => $e->getMessage(),
                'product_id' => $product->id,
                'type' => $type,
                'quantity' => $quantity,
                'user_id' => auth()->id()
            ]);
            throw $e;
        }
    }

    public function adjustStock(Product $product, int $newQuantity, string $reason): StockMovement
    {
        return $this->recordStockMovement($product, 'adjustment', $newQuantity, $reason);
    }

    public function stockIn(Product $product, int $quantity, string $description, $reference = null): StockMovement
    {
        return $this->recordStockMovement($product, 'in', $quantity, $description, $reference);
    }

    public function stockOut(Product $product, int $quantity, string $description, $reference = null): StockMovement
    {
        return $this->recordStockMovement($product, 'out', $quantity, $description, $reference);
    }

    public function stockOpname(Product $product, int $actualQuantity, string $notes): StockMovement
    {
        return $this->recordStockMovement($product, 'opname', $actualQuantity, "Stock opname: {$notes}");
    }
}
