<?php

namespace App\Http\Controllers;

use App\Models\CashRegister;
use App\Models\CashMovement;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PosController extends Controller
{
    // Verifica si hay caja abierta EN LA TIENDA (así empleados pueden usarla)
    public function checkRegister(Request $request)
    {
        $register = CashRegister::where('tenant_id', $request->user()->tenant_id)
            ->where('status', 'open')
            ->first();

        if ($register) {
            // Cargar movimientos y ventas del día para el reporte visual
            $register->load(['sales.user', 'sales.items.product', 'user']);
            $movements = CashMovement::where('cash_register_id', $register->id)->with('user')->get();
            $register->movements = $movements;
        }

        return response()->json(['register' => $register]);
    }

    public function history(Request $request)
    {
        if ($request->user()->role !== 'owner') {
            return response()->json(['message' => 'Solo el dueño ve el historial'], 403);
        }
        $registers = CashRegister::where('tenant_id', $request->user()->tenant_id)
            ->orderBy('id', 'desc')
            ->with(['user'])
            ->get();
        return response()->json($registers);
    }

    // Abre una nueva caja, solo 1 por tienda
    public function openRegister(Request $request)
    {
        $hasOpen = CashRegister::where('tenant_id', $request->user()->tenant_id)
            ->where('status', 'open')
            ->exists();

        if ($hasOpen) {
            return response()->json(['message' => 'Ya hay una caja abierta en la tienda.'], 400);
        }

        $validated = $request->validate([
            'initial_balance' => 'required|numeric|min:0'
        ]);

        $register = CashRegister::create([
            'tenant_id' => $request->user()->tenant_id,
            'user_id' => $request->user()->id,
            'initial_balance' => $validated['initial_balance'],
            'status' => 'open',
            'opened_at' => now(),
        ]);

        return response()->json($register, 201);
    }

    // Cierra la caja verificando cuadre manual
    public function closeRegister(Request $request)
    {
        $register = CashRegister::where('tenant_id', $request->user()->tenant_id)
            ->where('status', 'open')
            ->firstOrFail();

        $validated = $request->validate([
            'manual_count' => 'required|numeric'
        ]);

        $totalSales = Sale::where('cash_register_id', $register->id)->sum('total_amount');
        
        $incomes = CashMovement::where('cash_register_id', $register->id)->where('type', 'income')->sum('amount');
        $expenses = CashMovement::where('cash_register_id', $register->id)->where('type', 'expense')->sum('amount');

        $expectedAmount = $register->initial_balance + $totalSales + $incomes - $expenses;
        $difference = $validated['manual_count'] - $expectedAmount;

        $register->update([
            'status' => 'closed',
            'closed_at' => now(),
            'expected_amount' => $expectedAmount,
            'final_balance' => $validated['manual_count'], // final physical count
            'difference' => $difference
        ]);

        return response()->json([
            'message' => 'Caja cerrada permanentemente', 
            'difference' => $difference,
            'expected' => $expectedAmount
        ]);
    }

    public function addMovement(Request $request)
    {
        $register = CashRegister::where('tenant_id', $request->user()->tenant_id)
            ->where('status', 'open')
            ->firstOrFail();

        $validated = $request->validate([
            'type' => 'required|in:income,expense',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'required|string',
            'category' => 'nullable|string'
        ]);

        $mov = CashMovement::create([
            'tenant_id' => $request->user()->tenant_id,
            'cash_register_id' => $register->id,
            'user_id' => $request->user()->id,
            'type' => $validated['type'],
            'amount' => $validated['amount'],
            'description' => $validated['description'],
            'category' => $validated['category'] ?? 'General',
        ]);

        return response()->json($mov, 201);
    }

    public function checkout(Request $request)
    {
        $register = CashRegister::where('tenant_id', $request->user()->tenant_id)
            ->where('status', 'open')
            ->first();

        if (!$register) {
            return response()->json(['message' => 'Debes abrir caja primero.'], 400);
        }

        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        try {
            DB::beginTransaction();

            $total = 0;
            $saleItemsData = [];

            $tenant = $request->user()->tenant;

            foreach ($validated['items'] as $item) {
                $product = Product::where('id', $item['product_id'])->lockForUpdate()->first();
                
                if ($product->stock < $item['quantity']) {
                    throw new \Exception("Stock insuficiente para: {$product->name}");
                }

                $subtotal = $product->selling_price * $item['quantity'];
                $total += $subtotal;

                $saleItemsData[] = [
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $product->selling_price,
                    'subtotal' => $subtotal,
                ];

                $newStock = $product->stock - $item['quantity'];
                
                // Módulo PRO: Alerta Stock Mail Dummy
                if ($tenant->plan === 'pro' && $newStock <= $product->min_stock && $product->stock > $product->min_stock) {
                    \Illuminate\Support\Facades\Log::info("PLAN PRO - ALERTA EMAIL ENVIADA: El producto '{$product->name}' ($product->internal_code) bajó a {$newStock} unidades (min: {$product->min_stock}) en la tienda {$tenant->name}.");
                }

                $product->decrement('stock', $item['quantity']);
            }

            $sale = Sale::create([
                'cash_register_id' => $register->id,
                'user_id' => $request->user()->id,
                'total_amount' => $total,
            ]);

            foreach ($saleItemsData as $si) {
                $si['sale_id'] = $sale->id;
                SaleItem::create($si);
            }

            DB::commit();
            return response()->json(['message' => 'Venta completada', 'sale_id' => $sale->id], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }
}
