<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\Product;
use Illuminate\Http\Request;
use Carbon\Carbon;

class TenantDashboardController extends Controller
{
    public function index(Request $request)
    {
        $today = Carbon::today();

        // Base metrics
        $salesTodayQuery = Sale::whereDate('created_at', $today);
        $totalSalesCount = $salesTodayQuery->count();
        $totalRevenue = $salesTodayQuery->sum('total_amount');

        // Total Items Sold Today
        $itemsSold = Sale::whereDate('sales.created_at', $today)
            ->join('sale_items', 'sales.id', '=', 'sale_items.sale_id')
            ->sum('sale_items.quantity') ?? 0;

        // Calculate Cost of Goods Sold to find Net Profit
        $costOfSales = Sale::whereDate('sales.created_at', $today)
            ->join('sale_items', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->selectRaw('SUM(sale_items.quantity * products.cost_price) as total_cost')
            ->value('total_cost') ?? 0;

        $netProfit = $totalRevenue - $costOfSales;

        // Top 5 Products Below Min Stock
        $lowStockProducts = Product::where('tenant_id', $request->user()->tenant_id)
            ->whereColumn('stock', '<=', 'min_stock')
            ->where('is_active', true)
            ->orderBy('stock', 'asc')
            ->take(5)
            ->get();

        // 1. Estado de la caja
        $register = \App\Models\CashRegister::where('tenant_id', $request->user()->tenant_id)
            ->where('status', 'open')
            ->first();

        // 2. Movimientos de caja del día o últimos 5
        $recentMovements = collect();
        $todayIncomes = 0;
        $todayExpenses = 0;

        if ($register) {
            $recentMovements = \App\Models\CashMovement::where('cash_register_id', $register->id)
                ->with('user:id,name')
                ->orderBy('created_at', 'desc')
                ->take(5)
                ->get();
                
            $todayIncomes = \App\Models\CashMovement::where('cash_register_id', $register->id)->where('type', 'income')->sum('amount');
            $todayExpenses = \App\Models\CashMovement::where('cash_register_id', $register->id)->where('type', 'expense')->sum('amount');
        } else {
            // Si la caja está cerrada, mostrar del día actual en general
            $recentMovements = \App\Models\CashMovement::where('tenant_id', $request->user()->tenant_id)
                ->whereDate('created_at', $today)
                ->with('user:id,name')
                ->orderBy('created_at', 'desc')
                ->take(5)
                ->get();
            $todayIncomes = \App\Models\CashMovement::where('tenant_id', $request->user()->tenant_id)
                ->whereDate('created_at', $today)->where('type', 'income')->sum('amount');
            $todayExpenses = \App\Models\CashMovement::where('tenant_id', $request->user()->tenant_id)
                ->whereDate('created_at', $today)->where('type', 'expense')->sum('amount');
        }

        $data = [
            'today_sales_count' => $totalSalesCount,
            'today_revenue' => (float)$totalRevenue,
            'today_items_sold' => (int)$itemsSold,
            'today_net_profit' => (float)$netProfit,
            'low_stock_products' => $lowStockProducts,
            'cash_status' => $register ? 'open' : 'closed',
            'cash_register' => $register,
            'today_incomes' => (float)$todayIncomes,
            'today_expenses' => (float)$todayExpenses,
            'recent_movements' => $recentMovements
        ];

        // Security check: Hide financial data from 'employee'
        if ($request->user()->role === 'employee') {
            $data['today_revenue'] = 'RESTRICTED';
            $data['today_net_profit'] = 'RESTRICTED';
            $data['today_incomes'] = 'RESTRICTED';
            $data['today_expenses'] = 'RESTRICTED';
        }

        return response()->json($data);
    }
}
