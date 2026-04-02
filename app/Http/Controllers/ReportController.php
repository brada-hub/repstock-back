<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Product;
use App\Models\CashRegister;
use App\Models\CashMovement;
use App\Models\Supplier;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        if ($request->user()->role !== 'owner') {
            return response()->json(['message' => 'Solo el propietario tiene acceso a los informes financieros.'], 403);
        }

        $tenantId = $request->user()->tenant_id;
        $tenant = \App\Models\Tenant::find($tenantId);
        
        // Parser de fechas
        $startDate = $request->input('start_date') ? Carbon::parse($request->input('start_date'))->startOfDay() : Carbon::now()->startOfMonth();
        $endDate = $request->input('end_date') ? Carbon::parse($request->input('end_date'))->endOfDay() : Carbon::now()->endOfDay();

        // Límite de Plan Básico: Solo mes actual
        if ($tenant->plan === 'basic') {
            $startOfCurrentMonth = Carbon::now()->startOfMonth();
            if ($startDate->lessThan($startOfCurrentMonth)) {
                $startDate = $startOfCurrentMonth;
            }
        }

        $diffInDays = $startDate->diffInDays($endDate);
        if ($diffInDays == 0) $diffInDays = 1;

        $prevStartDate = $startDate->copy()->subDays($diffInDays);
        $prevEndDate = $endDate->copy()->subDays($diffInDays);

        // ==========================
        // 1. REPORTE DE VENTAS
        // ==========================
        $salesPeriod = Sale::where('tenant_id', $tenantId)->whereBetween('created_at', [$startDate, $endDate])->sum('total_amount');
        $salesPrevPeriod = Sale::where('tenant_id', $tenantId)->whereBetween('created_at', [$prevStartDate, $prevEndDate])->sum('total_amount');

        $dailySales = Sale::where('tenant_id', $tenantId)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('DATE(created_at) as date, SUM(total_amount) as total')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // ==========================
        // 2. REPORTE DE PRODUCTOS
        // ==========================
        $topSelling = SaleItem::join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->where('sales.tenant_id', $tenantId)
            ->whereBetween('sales.created_at', [$startDate, $endDate])
            ->selectRaw('products.name, SUM(sale_items.quantity) as total_qty, SUM(sale_items.subtotal) as total_revenue')
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('total_qty')
            ->take(10)
            ->get()
            ->map(function($item) {
                return [
                    'name' => $item->name,
                    'total_qty' => (int)$item->total_qty,
                    'total_revenue' => (float)$item->total_revenue
                ];
            });

        $lowStock = Product::where('tenant_id', $tenantId)->whereColumn('stock', '<=', 'min_stock')->get(['name', 'stock', 'min_stock']);
        
        $productsWithCost = Product::where('tenant_id', $tenantId)->where('cost_price', '>', 0)->get(['cost_price', 'selling_price']);
        $totalMargin = 0;
        foreach ($productsWithCost as $p) {
            $totalMargin += (($p->selling_price - $p->cost_price) / $p->cost_price) * 100;
        }
        $avgMargin = $productsWithCost->count() > 0 ? $totalMargin / $productsWithCost->count() : 0;

        // ==========================
        // 3. REPORTE DE CAJA DIARIA
        // ==========================
        $cashRegisters = CashRegister::where('tenant_id', $tenantId)
            ->whereBetween('opened_at', [$startDate, $endDate])
            ->get(['id', 'opened_at', 'closed_at', 'status', 'initial_balance', 'final_balance', 'difference']);

        $totalIncomes = CashMovement::where('tenant_id', $tenantId)->where('type', 'income')->whereBetween('created_at', [$startDate, $endDate])->sum('amount');
        $totalExpenses = CashMovement::where('tenant_id', $tenantId)->where('type', 'expense')->whereBetween('created_at', [$startDate, $endDate])->sum('amount');

        $costOfSoldItems = SaleItem::join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->where('sales.tenant_id', $tenantId)
            ->whereBetween('sales.created_at', [$startDate, $endDate])
            ->selectRaw('SUM(sale_items.quantity * products.cost_price) as total_cost')
            ->value('total_cost') ?? 0;

        $netProfit = ($salesPeriod - $costOfSoldItems) + $totalIncomes - $totalExpenses;

        // ==========================
        // 4. REPORTE DE PROVEEDORES
        // ==========================
        $purchasesBySupplier = Supplier::where('tenant_id', $tenantId)
            ->with(['products'])
            ->get()
            ->map(function($supplier) {
                return [
                    'name' => $supplier->name,
                    'inventory_value' => $supplier->products->sum(function($product) {
                        return $product->stock * $product->cost_price;
                    })
                ];
            });

        $productsWithoutSupplier = Product::where('tenant_id', $tenantId)->whereNull('supplier_id')->get(['name', 'stock', 'internal_code']);

        return response()->json([
            'sales' => [
                'current_total' => (float)$salesPeriod,
                'previous_total' => (float)$salesPrevPeriod,
                'growth_percentage' => $salesPrevPeriod > 0 ? (($salesPeriod - $salesPrevPeriod) / $salesPrevPeriod) * 100 : ($salesPeriod > 0 ? 100 : 0),
                'daily_chart' => $dailySales
            ],
            'products' => [
                'top_selling' => $topSelling,
                'low_stock' => $lowStock,
                'avg_margin' => (float)$avgMargin
            ],
            'cash' => [
                'registers' => $cashRegisters,
                'incomes' => (float)$totalIncomes,
                'expenses' => (float)$totalExpenses,
                'net_profit' => (float)$netProfit
            ],
            'suppliers' => [
                'inventory_value_by_supplier' => $purchasesBySupplier->sortByDesc('inventory_value')->values()->all(),
                'without_supplier' => $productsWithoutSupplier
            ]
        ]);
    }
}
