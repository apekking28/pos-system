<x-filament-panels::page>
    <div class="max-w-2xl mx-auto">
        <!-- Receipt -->
        <div class="bg-white rounded-lg shadow-lg p-8" id="receipt">
            <!-- Header -->
            <div class="text-center border-b pb-4 mb-4">
                <h1 class="text-2xl font-bold">POS SYSTEM</h1>
                <p class="text-sm text-gray-600">Transaction Receipt</p>
                <p class="text-xs text-gray-500 mt-1">{{ $transaction->transaction_date->format('Y-m-d H:i') }}</p>
            </div>

            <!-- Transaction Info -->
            <div class="mb-4">
                <div class="flex justify-between text-sm">
                    <span class="text-gray-600">Transaction No:</span>
                    <span class="font-semibold">{{ $transaction->transaction_number }}</span>
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-gray-600">Cashier:</span>
                    <span>{{ $transaction->user->name }}</span>
                </div>
                @if($transaction->customer)
                <div class="flex justify-between text-sm">
                    <span class="text-gray-600">Customer:</span>
                    <span>{{ $transaction->customer->name }}</span>
                </div>
                @endif
                <div class="flex justify-between text-sm">
                    <span class="text-gray-600">Payment:</span>
                    <span class="uppercase">{{ $transaction->payment_method }}</span>
                </div>
            </div>

            <!-- Items -->
            <div class="border-t border-b py-4 mb-4">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b">
                            <th class="text-left py-1">Item</th>
                            <th class="text-center py-1">Qty</th>
                            <th class="text-right py-1">Price</th>
                            <th class="text-right py-1">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($transaction->transactionItems as $item)
                        <tr class="border-b">
                            <td class="py-2">{{ $item->product->name }}</td>
                            <td class="text-center">{{ $item->quantity }}</td>
                            <td class="text-right">Rp {{ number_format($item->price, 0, ',', '.') }}</td>
                            <td class="text-right">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Totals -->
            <div class="space-y-2">
                <div class="flex justify-between text-sm">
                    <span class="text-gray-600">Subtotal</span>
                    <span>Rp {{ number_format($transaction->subtotal, 0, ',', '.') }}</span>
                </div>
                @if($transaction->discount_amount > 0)
                <div class="flex justify-between text-sm">
                    <span class="text-gray-600">Discount</span>
                    <span class="text-red-600">-Rp {{ number_format($transaction->discount_amount, 0, ',', '.') }}</span>
                </div>
                @endif
                <div class="flex justify-between text-lg font-bold border-t pt-2">
                    <span>Total</span>
                    <span class="text-blue-600">Rp {{ number_format($transaction->total_price, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-gray-600">Paid</span>
                    <span>Rp {{ number_format($transaction->paid_amount, 0, ',', '.') }}</span>
                </div>
                @if($transaction->change_amount > 0)
                <div class="flex justify-between text-sm text-green-600">
                    <span>Change</span>
                    <span>Rp {{ number_format($transaction->change_amount, 0, ',', '.') }}</span>
                </div>
                @endif
            </div>

            <!-- Footer -->
            <div class="mt-6 pt-4 border-t text-center text-xs text-gray-500">
                <p>Thank you for shopping!</p>
                @if($transaction->customer && $transaction->customer->is_member)
                <p class="mt-1">Points earned: {{ intval($transaction->total_price / 1000) }}</p>
                @endif
            </div>
        </div>

        <!-- Actions -->
        <div class="mt-6 flex justify-center gap-4">
            <button 
                onclick="window.print()" 
                class="px-6 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 flex items-center gap-2"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                Print Receipt
            </button>

            <a 
                href="{{ PosPage::getUrl() }}" 
                class="px-6 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 flex items-center gap-2"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                </svg>
                New Transaction
            </a>

            <a 
                href="{{ \App\Filament\Resources\Transactions\TransactionResource::getUrl('index') }}" 
                class="px-6 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 flex items-center gap-2"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                </svg>
                View All Transactions
            </a>
        </div>

        <!-- Transaction Details -->
        <div class="mt-8 bg-gray-50 rounded-lg p-6">
            <h2 class="text-lg font-semibold mb-4">Transaction Details</h2>
            <div class="grid grid-cols-2 gap-4 text-sm">
                <div>
                    <span class="text-gray-600">Transaction Number:</span>
                    <span class="font-medium ml-2">{{ $transaction->transaction_number }}</span>
                </div>
                <div>
                    <span class="text-gray-600">Status:</span>
                    <span class="px-2 py-1 rounded text-xs 
                        @if($transaction->status === 'completed') bg-green-100 text-green-800
                        @elseif($transaction->status === 'pending') bg-yellow-100 text-yellow-800
                        @else bg-red-100 text-red-800 @endif">
                        {{ ucfirst($transaction->status) }}
                    </span>
                </div>
                <div>
                    <span class="text-gray-600">Date & Time:</span>
                    <span class="font-medium ml-2">{{ $transaction->transaction_date->format('Y-m-d H:i:s') }}</span>
                </div>
                <div>
                    <span class="text-gray-600">Items Count:</span>
                    <span class="font-medium ml-2">{{ $transaction->transactionItems->count() }} items</span>
                </div>
            </div>

            @if($transaction->notes)
            <div class="mt-4">
                <span class="text-gray-600">Notes:</span>
                <p class="mt-1 text-sm">{{ $transaction->notes }}</p>
            </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
