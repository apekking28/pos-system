<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt - {{ $transaction->transaction_number }}</title>
    <style>
        body {
            font-family: 'Courier New', monospace;
            max-width: 80mm;
            margin: 0 auto;
            padding: 10px;
        }
        .receipt {
            border: 1px dashed #ccc;
            padding: 15px;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .border-t { border-top: 1px dashed #000; }
        .border-b { border-bottom: 1px dashed #000; }
        .py-2 { padding-top: 0.5rem; padding-bottom: 0.5rem; }
        .mb-4 { margin-bottom: 1rem; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 5px 0; }
    </style>
</head>
<body>
    <div class="receipt">
        <!-- Header -->
        <div class="text-center border-b pb-2 mb-4">
            <h1 class="font-bold text-xl">POS SYSTEM</h1>
            <p class="text-sm">Transaction Receipt</p>
            <p class="text-xs">{{ $transaction->transaction_date->format('Y-m-d H:i') }}</p>
        </div>

        <!-- Transaction Info -->
        <div class="mb-4 text-sm">
            <p><strong>No:</strong> {{ $transaction->transaction_number }}</p>
            <p><strong>Cashier:</strong> {{ $transaction->user->name }}</p>
            @if($transaction->customer)
            <p><strong>Customer:</strong> {{ $transaction->customer->name }}</p>
            @endif
            <p><strong>Payment:</strong> {{ strtoupper($transaction->payment_method) }}</p>
        </div>

        <!-- Items -->
        <table class="border-b border-t py-2 mb-4">
            <thead>
                <tr>
                    <th class="text-left">Item</th>
                    <th class="text-center">Qty</th>
                    <th class="text-right">Price</th>
                    <th class="text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($transaction->transactionItems as $item)
                <tr>
                    <td>{{ $item->product->name }}</td>
                    <td class="text-center">{{ $item->quantity }}</td>
                    <td class="text-right">{{ number_format($item->price, 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($item->subtotal, 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Totals -->
        <div class="text-sm">
            <div class="flex justify-between">
                <span>Subtotal:</span>
                <span>Rp {{ number_format($transaction->subtotal, 0, ',', '.') }}</span>
            </div>
            @if($transaction->discount_amount > 0)
            <div class="flex justify-between">
                <span>Discount:</span>
                <span>-Rp {{ number_format($transaction->discount_amount, 0, ',', '.') }}</span>
            </div>
            @endif
            <div class="font-bold text-lg border-t pt-2 mt-2 flex justify-between">
                <span>Total:</span>
                <span>Rp {{ number_format($transaction->total_price, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between">
                <span>Paid:</span>
                <span>Rp {{ number_format($transaction->paid_amount, 0, ',', '.') }}</span>
            </div>
            @if($transaction->change_amount > 0)
            <div class="flex justify-between text-lg">
                <span>Change:</span>
                <span>Rp {{ number_format($transaction->change_amount, 0, ',', '.') }}</span>
            </div>
            @endif
        </div>

        <!-- Footer -->
        <div class="text-center mt-6 pt-4 border-t text-xs">
            <p>Thank you for shopping!</p>
            @if($transaction->customer && $transaction->customer->is_member)
            <p>Points earned: {{ intval($transaction->total_price / 1000) }}</p>
            @endif
        </div>
    </div>

    <script>
        window.onload = function() {
            window.print();
            window.onafterprint = function() {
                window.close();
            };
        };
    </script>
</body>
</html>
