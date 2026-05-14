<?php

namespace App\Filament\Resources\Transactions\Pages;

use App\Filament\Resources\Transactions\TransactionResource;
use App\Models\Customer;
use App\Models\Product;
use Filament\Pages\Page;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Form;
use Filament\Forms\Components;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Session;
use App\Services\TransactionService;

class PosPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $resource = TransactionResource::class;
    
    public function getView(): string
    {
        return 'filament.resources.transactions.pages.pos-page';
    }
    
    public static function getNavigationLabel(): string
    {
        return 'POS Terminal';
    }

    public static function getNavigationIcon(): string
    {
        return 'heroicon-o-shopping-cart';
    }

    public static function getNavigationSort(): int
    {
        return 1;
    }
    
    public ?array $data = [];
    public $cart = [];
    public $selectedCustomer = null;
    public $paymentMethod = 'cash';
    public $paidAmount = 0;
    public $discountAmount = 0;

    public function mount(): void
    {
        $this->form->fill();
        $this->cart = Session::get('pos_cart', []);
        $this->selectedCustomer = Session::get('pos_customer');
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                //
            ])
            ->statePath('data');
    }

    public function addToCart($productId): void
    {
        $product = Product::find($productId);
        
        if (!$product) {
            Notification::make()
                ->danger()
                ->title('Product not found')
                ->send();
            return;
        }

        if ($product->stock <= 0) {
            Notification::make()
                ->danger()
                ->title('Product out of stock')
                ->send();
            return;
        }

        $existingKey = null;
        foreach ($this->cart as $key => $item) {
            if ($item['product_id'] == $productId) {
                $existingKey = $key;
                break;
            }
        }

        if ($existingKey !== null) {
            $requestedQuantity = $this->cart[$existingKey]['quantity'] + 1;
            if ($requestedQuantity > $product->stock) {
                Notification::make()
                    ->danger()
                    ->title('Insufficient stock')
                    ->body("Only {$product->stock} items available")
                    ->send();
                return;
            }
            $this->cart[$existingKey]['quantity'] = $requestedQuantity;
        } else {
            $this->cart[] = [
                'product_id' => $product->id,
                'name' => $product->name,
                'price' => $product->sell_price,
                'quantity' => 1,
                'max_quantity' => $product->stock,
                'subtotal' => $product->sell_price,
            ];
        }

        $this->updateCartSession();
        $this->calculateTotals();
    }

    public function removeFromCart($key): void
    {
        unset($this->cart[$key]);
        $this->cart = array_values($this->cart); // Re-index array
        $this->updateCartSession();
        $this->calculateTotals();
    }

    public function updateQuantity($key, $quantity): void
    {
        if ($quantity <= 0) {
            $this->removeFromCart($key);
            return;
        }

        $product = Product::find($this->cart[$key]['product_id']);
        
        if ($quantity > $product->stock) {
            Notification::make()
                ->danger()
                ->title('Insufficient stock')
                ->body("Only {$product->stock} items available")
                ->send();
            return;
        }

        $this->cart[$key]['quantity'] = $quantity;
        $this->cart[$key]['subtotal'] = $quantity * $this->cart[$key]['price'];
        $this->updateCartSession();
        $this->calculateTotals();
    }

    public function setCustomer($customerId): void
    {
        $this->selectedCustomer = $customerId ? Customer::find($customerId) : null;
        Session::put('pos_customer', $this->selectedCustomer?->id);
    }

    public function calculateTotals(): void
    {
        $this->subtotal = collect($this->cart)->sum('subtotal');
        $this->total = $this->subtotal - $this->discountAmount;
        $this->changeAmount = max(0, $this->paidAmount - $this->total);
    }

    protected function updateCartSession(): void
    {
        Session::put('pos_cart', $this->cart);
    }

    public function processPayment(): void
    {
        if (empty($this->cart)) {
            Notification::make()
                ->danger()
                ->title('Cart is empty')
                ->send();
            return;
        }

        if ($this->paidAmount < $this->total) {
            Notification::make()
                ->danger()
                ->title('Insufficient payment')
                ->body("Payment amount: Rp " . number_format($this->paidAmount, 0, ',', '.') . " is less than total: Rp " . number_format($this->total, 0, ',', '.'))
                ->send();
            return;
        }

        try {
            $transactionService = app(TransactionService::class);

            $transactionData = [
                'customer_id' => $this->selectedCustomer?->id,
                'payment_method' => $this->paymentMethod,
                'discount_amount' => $this->discountAmount,
                'paid_amount' => $this->paidAmount,
                'items' => collect($this->cart)->map(function ($item) {
                    return [
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'discount_amount' => 0,
                    ];
                })->toArray(),
            ];

            $transaction = $transactionService->createTransaction($transactionData);

            // Clear cart and customer
            $this->cart = [];
            $this->selectedCustomer = null;
            $this->paidAmount = 0;
            $this->discountAmount = 0;
            Session::forget(['pos_cart', 'pos_customer']);

            Notification::make()
                ->success()
                ->title('Transaction completed!')
                ->body("Transaction #{$transaction->transaction_number} created successfully")
                ->send();

            // Redirect to receipt view
            $this->redirect(PosReceiptPage::getUrl(['record' => $transaction->id]));

        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->title('Transaction failed')
                ->body($e->getMessage())
                ->send();
        }
    }

    public function clearCart(): void
    {
        $this->cart = [];
        $this->selectedCustomer = null;
        $this->paidAmount = 0;
        $this->discountAmount = 0;
        Session::forget(['pos_cart', 'pos_customer']);
        $this->calculateTotals();
    }

    public function getSubtotalProperty(): float
    {
        return collect($this->cart)->sum('subtotal');
    }

    public function getTotalProperty(): float
    {
        return $this->subtotal - $this->discountAmount;
    }

    public function getChangeAmountProperty(): float
    {
        return max(0, $this->paidAmount - $this->total);
    }

    public function getTotalItemsProperty(): int
    {
        return collect($this->cart)->sum('quantity');
    }

    public function getProductsProperty()
    {
        return Product::where('is_active', true)->where('stock', '>', 0)->get();
    }

    public function getCustomersProperty()
    {
        return Customer::where('is_active', true)->get();
    }
}
