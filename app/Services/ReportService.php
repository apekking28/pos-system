<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\Product;
use App\Models\Customer;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function getDailySalesReport($date = null): array
    {
        $date = $date ?? now()->toDateString();
        
        $transactions = Transaction::whereDate('transaction_date', $date)
            ->completed()
            ->get();

        $totalRevenue = $transactions->sum('total_price');
        $totalProfit = $transactions->sum('profit');
        $totalItems = Transaction::whereDate('transaction_date', $date)
            ->with('transactionItems')
            ->get()
            ->pluck('transactionItems')
            ->flatten()
            ->sum('quantity');

        // Get top products
        $topProducts = Product::select('products.*', DB::raw('SUM(transaction_items.quantity) as total_sold'))
            ->join('transaction_items', 'products.id', '=', 'transaction_items.product_id')
            ->join('transactions', 'transaction_items.transaction_id', '=', 'transactions.id')
            ->whereDate('transactions.transaction_date', $date)
            ->where('transactions.status', 'completed')
            ->groupBy('products.id')
            ->orderBy('total_sold', 'desc')
            ->limit(5)
            ->get();

        return [
            'date' => $date,
            'total_transactions' => $transactions->count(),
            'total_revenue' => $totalRevenue,
            'total_profit' => $totalProfit,
            'total_items_sold' => $totalItems,
            'average_transaction_value' => $transactions->count() > 0 ? $totalRevenue / $transactions->count() : 0,
            'top_products' => $topProducts,
            'transactions' => $transactions,
        ];
    }

    public function getMonthlySalesReport($year = null, $month = null): array
    {
        $year = $year ?? now()->year;
        $month = $month ?? now()->month;
        
        $transactions = Transaction::whereYear('transaction_date', $year)
            ->whereMonth('transaction_date', $month)
            ->completed()
            ->get();

        $dailyBreakdown = Transaction::select(
                DB::raw('DATE(transaction_date) as date'),
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(total_price) as revenue')
            )
            ->whereYear('transaction_date', $year)
            ->whereMonth('transaction_date', $month)
            ->where('status', 'completed')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return [
            'year' => $year,
            'month' => $month,
            'total_transactions' => $transactions->count(),
            'total_revenue' => $transactions->sum('total_price'),
            'total_profit' => $transactions->sum(function($t) { return $t->profit; }),
            'daily_breakdown' => $dailyBreakdown,
        ];
    }

    public function getYearlySalesReport($year = null): array
    {
        $year = $year ?? now()->year;
        
        $transactions = Transaction::whereYear('transaction_date', $year)
            ->completed()
            ->get();

        $monthlyBreakdown = Transaction::select(
                DB::raw('MONTH(transaction_date) as month'),
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(total_price) as revenue')
            )
            ->whereYear('transaction_date', $year)
            ->where('status', 'completed')
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return [
            'year' => $year,
            'total_transactions' => $transactions->count(),
            'total_revenue' => $transactions->sum('total_price'),
            'total_profit' => $transactions->sum(function($t) { return $t->profit; }),
            'monthly_breakdown' => $monthlyBreakdown,
        ];
    }

    public function getStockReport(): array
    {
        $products = Product::with('category')->get();
        
        $lowStockProducts = $products->filter(function($product) {
            return $product->isLowStock();
        });

        $outOfStockProducts = $products->filter(function($product) {
            return $product->stock === 0;
        });

        $stockValue = $products->sum(function($product) {
            return $product->stock * $product->buy_price;
        });

        return [
            'total_products' => $products->count(),
            'low_stock_count' => $lowStockProducts->count(),
            'out_of_stock_count' => $outOfStockProducts->count(),
            'total_stock_value' => $stockValue,
            'low_stock_products' => $lowStockProducts,
            'out_of_stock_products' => $outOfStockProducts,
        ];
    }

    public function getProfitReport($startDate = null, $endDate = null): array
    {
        $startDate = $startDate ?? now()->startOfMonth();
        $endDate = $endDate ?? now()->endOfDay();
        
        $transactions = Transaction::whereBetween('transaction_date', [$startDate, $endDate])
            ->completed()
            ->get();

        $totalRevenue = $transactions->sum('total_price');
        $totalCost = 0;
        
        foreach ($transactions as $transaction) {
            foreach ($transaction->transactionItems as $item) {
                $totalCost += $item->product->buy_price * $item->quantity;
            }
        }

        $totalProfit = $totalRevenue - $totalCost;
        $profitMargin = $totalRevenue > 0 ? ($totalProfit / $totalRevenue) * 100 : 0;

        return [
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $endDate->format('Y-m-d'),
            'total_revenue' => $totalRevenue,
            'total_cost' => $totalCost,
            'total_profit' => $totalProfit,
            'profit_margin' => $profitMargin,
            'transaction_count' => $transactions->count(),
        ];
    }

    public function getCustomerReport(): array
    {
        $totalCustomers = Customer::count();
        $memberCustomers = Customer::where('is_member', true)->count();
        
        $topCustomers = Customer::withCount('transactions')
            ->orderBy('transactions_count', 'desc')
            ->limit(10)
            ->get();

        return [
            'total_customers' => $totalCustomers,
            'member_customers' => $memberCustomers,
            'non_member_customers' => $totalCustomers - $memberCustomers,
            'top_customers' => $topCustomers,
        ];
    }
}
