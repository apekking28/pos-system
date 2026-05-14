<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex justify-between items-center">
            <div>
                <h1 class="text-2xl font-bold">Point of Sale</h1>
                <p class="text-gray-600">Process transactions quickly and easily</p>
            </div>
            <div class="flex gap-2">
                <x-filament::button 
                    color="danger" 
                    icon="heroicon-o-trash"
                    wire:click="clearCart"
                    disabled="{{ empty($cart) }}"
                >
                    Clear Cart
                </x-filament::button>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Products Section (2/3 width) -->
            <div class="lg:col-span-2 space-y-4">
                <!-- Search Bar -->
                <div class="bg-white rounded-lg shadow p-4">
                    <input 
                        type="text" 
                        placeholder="Search products..." 
                        class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        id="product-search"
                    >
                </div>

                <!-- Products Grid -->
                <div class="grid grid-cols-2 md:grid-cols-3 gap-4" id="products-grid">
                    @foreach($this->products as $product)
                        <div 
                            class="bg-white rounded-lg shadow p-4 hover:shadow-lg transition-shadow cursor-pointer product-card"
                            data-product-id="{{ $product->id }}"
                            data-product-name="{{ $product->name }}"
                            data-product-price="{{ $product->sell_price }}"
                            data-product-stock="{{ $product->stock }}"
                        >
                            <div class="flex flex-col h-full">
                                <div class="flex-1">
                                    <h3 class="font-semibold text-sm mb-1">{{ $product->name }}</h3>
                                    <p class="text-xs text-gray-500 mb-2">{{ $product->category->name ?? 'Uncategorized' }}</p>
                                </div>
                                <div class="flex justify-between items-end">
                                    <div>
                                        <p class="text-lg font-bold text-blue-600">
                                            Rp {{ number_format($product->sell_price, 0, ',', '.') }}
                                        </p>
                                        <p class="text-xs {{ $product->isLowStock() ? 'text-red-500' : 'text-gray-500' }}">
                                            Stock: {{ $product->stock }}
                                        </p>
                                    </div>
                                    <button 
                                        class="bg-blue-500 text-white px-3 py-1 rounded hover:bg-blue-600 transition-colors text-sm add-to-cart-btn"
                                        data-product-id="{{ $product->id }}"
                                    >
                                        Add
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Cart Section (1/3 width) -->
            <div class="space-y-4">
                <!-- Customer Selection -->
                <div class="bg-white rounded-lg shadow p-4">
                    <h3 class="font-semibold mb-3">Customer</h3>
                    <select 
                        class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500"
                        wire:model.live="selectedCustomer"
                    >
                        <option value="">Walk-in Customer</option>
                        @foreach($this->customers as $customer)
                            <option value="{{ $customer->id }}">
                                {{ $customer->name }} 
                                {{ $customer->is_member ? '(Member)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @if($selectedCustomer && \App\Models\Customer::find($selectedCustomer))
                        <p class="text-xs text-gray-500 mt-2">
                            Points: {{ \App\Models\Customer::find($selectedCustomer)->points }}
                        </p>
                    @endif
                </div>

                <!-- Cart Items -->
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex justify-between items-center mb-3">
                        <h3 class="font-semibold">Shopping Cart</h3>
                        <span class="text-sm text-gray-500">{{ $this->totalItems }} items</span>
                    </div>

                    @if(empty($cart))
                        <div class="text-center py-8 text-gray-400">
                            <p class="text-sm">Your cart is empty</p>
                            <p class="text-xs mt-1">Add products to get started</p>
                        </div>
                    @else
                        <div class="space-y-3 max-h-64 overflow-y-auto">
                            @foreach($cart as $key => $item)
                                <div class="flex items-center justify-between p-2 bg-gray-50 rounded-lg">
                                    <div class="flex-1">
                                        <p class="text-sm font-medium">{{ $item['name'] }}</p>
                                        <p class="text-xs text-gray-500">
                                            Rp {{ number_format($item['price'], 0, ',', '.') }}
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <button 
                                            class="w-6 h-6 rounded bg-gray-200 hover:bg-gray-300 text-gray-700 text-xs"
                                            wire:click="updateQuantity({{ $key }}, {{ $item['quantity'] - 1 }})"
                                        >
                                            -
                                        </button>
                                        <span class="text-sm font-medium w-8 text-center">{{ $item['quantity'] }}</span>
                                        <button 
                                            class="w-6 h-6 rounded bg-gray-200 hover:bg-gray-300 text-gray-700 text-xs"
                                            wire:click="updateQuantity({{ $key }}, {{ $item['quantity'] + 1 }})"
                                        >
                                            +
                                        </button>
                                        <button 
                                            class="w-6 h-6 rounded bg-red-100 hover:bg-red-200 text-red-600 text-xs ml-2"
                                            wire:click="removeFromCart({{ $key }})"
                                        >
                                            ×
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Totals -->
                <div class="bg-white rounded-lg shadow p-4 space-y-2">
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">Subtotal</span>
                        <span>Rp {{ number_format($this->subtotal, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-sm items-center">
                        <span class="text-gray-600">Discount</span>
                        <input 
                            type="number" 
                            wire:model.live="discountAmount"
                            class="w-24 px-2 py-1 border rounded text-right text-sm"
                            placeholder="0"
                        >
                    </div>
                    <div class="flex justify-between text-sm items-center">
                        <span class="text-gray-600">Paid</span>
                        <input 
                            type="number" 
                            wire:model.live="paidAmount"
                            class="w-24 px-2 py-1 border rounded text-right text-sm"
                            placeholder="{{ $this->total }}"
                        >
                    </div>
                    <div class="border-t pt-2">
                        <div class="flex justify-between font-bold text-lg">
                            <span>Total</span>
                            <span class="text-blue-600">Rp {{ number_format($this->total, 0, ',', '.') }}</span>
                        </div>
                        @if($this->changeAmount > 0)
                            <div class="flex justify-between text-sm text-green-600 mt-1">
                                <span>Change</span>
                                <span>Rp {{ number_format($this->changeAmount, 0, ',', '.') }}</span>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Payment Method & Process -->
                <div class="bg-white rounded-lg shadow p-4 space-y-3">
                    <h3 class="font-semibold mb-2">Payment Method</h3>
                    <div class="grid grid-cols-3 gap-2">
                        <button 
                            class="p-2 rounded-lg border text-center text-sm {{ $paymentMethod === 'cash' ? 'bg-blue-500 text-white border-blue-500' : 'hover:bg-gray-50' }}"
                            wire:click="paymentMethod = 'cash'"
                        >
                            💵 Cash
                        </button>
                        <button 
                            class="p-2 rounded-lg border text-center text-sm {{ $paymentMethod === 'qris' ? 'bg-blue-500 text-white border-blue-500' : 'hover:bg-gray-50' }}"
                            wire:click="paymentMethod = 'qris'"
                        >
                            📱 QRIS
                        </button>
                        <button 
                            class="p-2 rounded-lg border text-center text-sm {{ $paymentMethod === 'transfer' ? 'bg-blue-500 text-white border-blue-500' : 'hover:bg-gray-50' }}"
                            wire:click="paymentMethod = 'transfer'"
                        >
                            🏦 Transfer
                        </button>
                    </div>

                    <x-filament::button 
                        color="success" 
                        size="lg"
                        icon="heroicon-o-shopping-cart"
                        wire:click="processPayment"
                        disabled="{{ empty($cart) || $paidAmount < $total }}"
                        class="w-full"
                    >
                        Process Payment
                    </x-filament::button>
                </div>
            </div>
        </div>
    </div>

    @script
    <script>
        // Add to cart functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Add to cart button clicks
            document.querySelectorAll('.add-to-cart-btn').forEach(button => {
                button.addEventListener('click', function(e) {
                    e.stopPropagation();
                    const productId = this.dataset.productId;
                    @this.call('addToCart', productId);
                });
            });

            // Product card clicks
            document.querySelectorAll('.product-card').forEach(card => {
                card.addEventListener('click', function() {
                    const productId = this.dataset.productId;
                    @this.call('addToCart', productId);
                });
            });

            // Search functionality
            const searchInput = document.getElementById('product-search');
            if (searchInput) {
                searchInput.addEventListener('input', function(e) {
                    const searchTerm = e.target.value.toLowerCase();
                    document.querySelectorAll('.product-card').forEach(card => {
                        const productName = card.dataset.productName.toLowerCase();
                        if (productName.includes(searchTerm)) {
                            card.style.display = 'block';
                        } else {
                            card.style.display = 'none';
                        }
                    });
                });
            }
        });
    </script>
    @endscript
</x-filament-panels::page>
