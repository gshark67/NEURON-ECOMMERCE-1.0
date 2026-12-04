<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalRevenue = (int) Order::query()
            ->whereNotIn('status', ['cancelled'])
            ->sum('total');

        $paidRevenue = (int) Order::query()
            ->whereIn('status', ['paid', 'processing', 'shipped', 'completed'])
            ->sum('total');

        $totalOrders = Order::query()->count();
        $pendingOrders = Order::query()->where('status', 'pending')->count();
        $totalProducts = Product::query()->count();
        $totalCategories = Category::query()->count();
        $totalCustomers = User::query()->where('role', 'customer')->count();

        $lowStockProducts = Product::query()
            ->with('category')
            ->where('stock', '<=', 10)
            ->orderBy('stock')
            ->limit(6)
            ->get();

        $recentOrders = Order::query()
            ->with('user')
            ->latest()
            ->limit(8)
            ->get();

        $topProducts = Product::query()
            ->with('category')
            ->orderByDesc('sold_count')
            ->limit(5)
            ->get();

        $statusCounts = Order::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return view('admin.dashboard', compact(
            'totalRevenue',
            'paidRevenue',
            'totalOrders',
            'pendingOrders',
            'totalProducts',
            'totalCategories',
            'totalCustomers',
            'lowStockProducts',
            'recentOrders',
            'topProducts',
            'statusCounts'
        ));
    }
}
