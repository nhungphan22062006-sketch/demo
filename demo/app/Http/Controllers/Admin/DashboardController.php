<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Contact;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalOrders = Order::count();

        // BR-014 & Section 6.11: Only Completed orders count towards recognized revenue
        $totalRevenue = (float) Order::where('order_status', Order::STATUS_COMPLETED)->sum('total_amount');

        $todayOrdersCount = Order::whereDate('created_at', Carbon::today())->count();
        $todayRevenue = (float) Order::where('order_status', Order::STATUS_COMPLETED)
            ->whereDate('created_at', Carbon::today())
            ->sum('total_amount');

        $totalCustomers = User::where('role', 'customer')->count();
        $totalProducts = Product::count();
        $unreadContactsCount = Contact::where('status', 'unread')->count();
        $activeBannersCount = Banner::where('status', 'active')->count();
        $activeStoresCount = Store::where('status', 'active')->count();

        $statusCounts = [
            'Pending' => Order::where('order_status', Order::STATUS_PENDING)->count(),
            'Confirmed' => Order::where('order_status', Order::STATUS_CONFIRMED)->count(),
            'Preparing' => Order::where('order_status', Order::STATUS_PREPARING)->count(),
            'Delivering' => Order::where('order_status', Order::STATUS_DELIVERING)->count(),
            'Completed' => Order::where('order_status', Order::STATUS_COMPLETED)->count(),
            'Cancelled' => Order::where('order_status', Order::STATUS_CANCELLED)->count(),
        ];

        // 7-day revenue & order activity
        $dailyStats = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $dayRevenue = (float) Order::where('order_status', Order::STATUS_COMPLETED)
                ->whereDate('created_at', $date)
                ->sum('total_amount');
            $dayOrders = Order::whereDate('created_at', $date)->count();

            $dailyStats[] = [
                'label' => $date->format('d/m'),
                'revenue' => $dayRevenue,
                'orders' => $dayOrders,
            ];
        }
        $maxDailyRevenue = max(1.0, (float) collect($dailyStats)->max('revenue'));

        $recentOrders = Order::with('user')
            ->latest()
            ->take(8)
            ->get();

        $topSelling = OrderItem::select('product_name', DB::raw('SUM(quantity) as total_sold'), DB::raw('SUM(line_total) as total_sales'))
            ->groupBy('product_name')
            ->orderByDesc('total_sold')
            ->take(5)
            ->get();

        return view('admin.dashboard', compact(
            'totalOrders',
            'totalRevenue',
            'todayOrdersCount',
            'todayRevenue',
            'totalCustomers',
            'totalProducts',
            'unreadContactsCount',
            'activeBannersCount',
            'activeStoresCount',
            'statusCounts',
            'dailyStats',
            'maxDailyRevenue',
            'recentOrders',
            'topSelling'
        ));
    }
}
