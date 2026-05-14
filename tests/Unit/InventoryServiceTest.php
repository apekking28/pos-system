<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryServiceTest extends TestCase
{
    use RefreshDatabase;

    protected InventoryService $inventoryService;
    protected User $user;
    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->inventoryService = app(InventoryService::class);
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
        
        $this->product = Product::factory()->create([
            'stock' => 50,
            'min_stock' => 10
        ]);
    }

    public function test_stock_in_increases_quantity()
    {
        $movement = $this->inventoryService->stockIn(
            $this->product,
            25,
            'Stock received from supplier'
        );

        $this->assertEquals(75, $this->product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $this->product->id,
            'type' => 'in',
            'quantity' => 25,
            'stock_before' => 50,
            'stock_after' => 75
        ]);
    }

    public function test_stock_out_decreases_quantity()
    {
        $movement = $this->inventoryService->stockOut(
            $this->product,
            15,
            'Sale transaction #123'
        );

        $this->assertEquals(35, $this->product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $this->product->id,
            'type' => 'out',
            'quantity' => 15,
            'stock_before' => 50,
            'stock_after' => 35
        ]);
    }

    public function test_stock_adjustment_sets_quantity()
    {
        $movement = $this->inventoryService->adjustStock(
            $this->product,
            100,
            'Physical inventory count correction'
        );

        $this->assertEquals(100, $this->product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $this->product->id,
            'type' => 'adjustment',
            'quantity' => 100,
            'stock_before' => 50,
            'stock_after' => 100
        ]);
    }

    public function test_stock_opname_updates_quantity()
    {
        $movement = $this->inventoryService->stockOpname(
            $this->product,
            45,
            'Quarterly stock opname'
        );

        $this->assertEquals(45, $this->product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $this->product->id,
            'type' => 'opname',
            'quantity' => 45,
            'stock_before' => 50,
            'stock_after' => 45
        ]);
    }

    public function test_low_stock_detection()
    {
        $this->product->update(['min_stock' => 5]);
        
        // Reduce stock below minimum
        $this->inventoryService->stockOut(
            $this->product,
            47,
            'Multiple sales'
        );

        $this->product->refresh();
        $this->assertTrue($this->product->isLowStock());
        $this->assertEquals(3, $this->product->stock);
    }

    public function test_stock_movement_has_reference()
    {
        $transaction = \App\Models\Transaction::factory()->create();
        
        $movement = $this->inventoryService->stockOut(
            $this->product,
            5,
            'Transaction #123',
            $transaction
        );

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $this->product->id,
            'reference_type' => get_class($transaction),
            'reference_id' => $transaction->id
        ]);
    }
}
