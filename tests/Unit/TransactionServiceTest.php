<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Models\Customer;
use App\Models\User;
use App\Services\TransactionService;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidTransactionDataException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionServiceTest extends TestCase
{
    use RefreshDatabase;

    protected TransactionService $transactionService;
    protected User $user;
    protected Customer $customer;
    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->transactionService = app(TransactionService::class);
        $this->user = User::factory()->create();
        $this->customer = Customer::factory()->create(['is_member' => true]);
        $this->product = Product::factory()->create([
            'stock' => 10,
            'buy_price' => 50000,
            'sell_price' => 85000
        ]);
    }

    public function test_create_transaction_successfully()
    {
        $transactionData = [
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'payment_method' => 'cash',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 2
                ]
            ]
        ];

        $transaction = $this->transactionService->createTransaction($transactionData);

        $this->assertDatabaseHas('transactions', [
            'transaction_number' => $transaction->transaction_number,
            'customer_id' => $this->customer->id,
            'total_price' => 170000
        ]);

        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $transaction->id,
            'product_id' => $this->product->id,
            'quantity' => 2
        ]);

        // Check stock was reduced
        $this->product->refresh();
        $this->assertEquals(8, $this->product->stock);
    }

    public function test_create_transaction_with_insufficient_stock()
    {
        $this->product->update(['stock' => 1]);

        $transactionData = [
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'payment_method' => 'cash',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 5
                ]
            ]
        ];

        $this->expectException(InsufficientStockException::class);
        $this->transactionService->createTransaction($transactionData);
    }

    public function test_create_transaction_with_empty_items()
    {
        $transactionData = [
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'payment_method' => 'cash',
            'items' => []
        ];

        $this->expectException(InvalidTransactionDataException::class);
        $this->transactionService->createTransaction($transactionData);
    }

    public function test_create_transaction_adds_customer_points()
    {
        $transactionData = [
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'payment_method' => 'cash',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 5
                ]
            ]
        ];

        $transaction = $this->transactionService->createTransaction($transactionData);

        $this->customer->refresh();
        $expectedPoints = (int) (425000 / 1000); // 425 points
        $this->assertEquals($expectedPoints, $this->customer->points);
    }

    public function test_cancel_transaction_successfully()
    {
        $transactionData = [
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'payment_method' => 'cash',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 3
                ]
            ]
        ];

        $transaction = $this->transactionService->createTransaction($transactionData);
        
        // Check stock was reduced
        $this->product->refresh();
        $this->assertEquals(7, $this->product->stock);

        // Cancel transaction
        $result = $this->transactionService->cancelTransaction($transaction);
        $this->assertTrue($result);

        // Check stock was restored
        $this->product->refresh();
        $this->assertEquals(10, $this->product->stock);

        // Check transaction status
        $transaction->refresh();
        $this->assertEquals('cancelled', $transaction->status);
    }

    public function test_cancel_transaction_deducts_customer_points()
    {
        $transactionData = [
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'payment_method' => 'cash',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 2
                ]
            ]
        ];

        $transaction = $this->transactionService->createTransaction($transactionData);
        
        $this->customer->refresh();
        $initialPoints = $this->customer->points;

        $this->transactionService->cancelTransaction($transaction);
        
        $this->customer->refresh();
        $this->assertEquals($initialPoints - 170, $this->customer->points);
    }
}
