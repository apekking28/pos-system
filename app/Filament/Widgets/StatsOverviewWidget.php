<?php

namespace App\Filament\Widgets;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\Customer;
use App\Models\Supplier;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class StatsOverviewWidget extends BaseWidget
{
    protected function getStats(): array
    {
        $todayRevenue = Transaction::whereDate('transaction_date', today())
            ->where('status', 'completed')
            ->sum('total_price');

        $todayTransactions = Transaction::whereDate('transaction_date', today())
            ->where('status', 'completed')
            ->count();

        $lowStockCount = Product::whereColumn('stock', '<=', 'min_stock')
            ->where('stock', '>', 0)
            ->count();

        $outOfStockCount = Product::where('stock', 0)->count();

        $totalCustomers = Customer::count();
        $memberCustomers = Customer::where('is_member', true)->count();

        return [
            Stat::make('Today\'s Revenue', 'Rp ' . number_format($todayRevenue, 0, ',', '.'))
                ->description('Today\'s sales')
                ->descriptionIcon('heroicon-o-currency-dollar')
                ->color('success'),

            Stat::make('Today\'s Transactions', $todayTransactions)
                ->description('Completed transactions')
                ->descriptionIcon('heroicon-o-shopping-cart')
                ->color('primary'),

            Stat::make('Low Stock Products', $lowStockCount)
                ->description('Products need restocking')
                ->descriptionIcon('heroicon-o-exclamation-triangle')
                ->color('warning'),

            Stat::make('Out of Stock', $outOfStockCount)
                ->description('Products unavailable')
                ->descriptionIcon('heroicon-o-x-circle')
                ->color('danger'),

            Stat::make('Total Customers', $totalCustomers)
                ->description("{$memberCustomers} members")
                ->descriptionIcon('heroicon-o-users')
                ->color('info'),

            Stat::make('Total Products', Product::count())
                ->description('Active products')
                ->descriptionIcon('heroicon-o-cube')
                ->color('gray'),
        ];
    }

    protected function getColumns(): int
    {
        return 3;
    }
}
