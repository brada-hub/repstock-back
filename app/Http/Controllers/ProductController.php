<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with('supplier');

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%$search%")
                  ->orWhere('internal_code', 'like', "%$search%");
            });
        }

        if ($request->has('category')) {
            $query->where('category', $request->category);
        }

        if ($request->has('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        $products = $query->orderBy('created_at', 'desc')->get();

        // Ocultar Costo y Margen a Empleados
        if ($request->user()->role === 'employee') {
            $products->transform(function ($product) {
                $product->makeHidden(['cost_price', 'margin']);
                return $product;
            });
        }

        return response()->json($products);
    }

    public function store(Request $request)
    {
        if ($request->user()->role === 'employee') {
            return response()->json(['message' => 'Los empleados no pueden crear productos.'], 403);
        }

        $tenant = $request->user()->tenant;
        if ($tenant->plan === 'basic' && Product::count() >= 200) {
            return response()->json([
                'error' => 'paywall',
                'message' => 'Tu plan Básico solo permite hasta 200 productos guardados. Haz upgrade a PRO o elimina productos antiguos para continuar.'
            ], 403);
        }

        $validated = $request->validate([
            'internal_code' => [
                'required', 
                'string', 
                Rule::unique('products')->where(function ($query) use ($request) {
                    return $query->where('tenant_id', $request->user()->tenant_id);
                })
            ],
            'name' => 'required|string',
            'category' => 'required|string',
            'brand' => 'nullable|string',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'cost_price' => 'numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'stock' => 'integer|min:0',
            'min_stock' => 'integer|min:0',
        ]);

        $product = Product::create($validated);
        return response()->json($product, 201);
    }

    public function show(Request $request, $id)
    {
        $product = Product::with('supplier')->findOrFail($id);

        if ($request->user()->role === 'employee') {
            $product->makeHidden(['cost_price', 'margin']);
        }

        return response()->json($product);
    }

    public function update(Request $request, $id)
    {
        if ($request->user()->role === 'employee') {
            return response()->json(['message' => 'Los empleados no pueden editar productos.'], 403);
        }

        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'internal_code' => [
                'string',
                Rule::unique('products')->where(function ($query) use ($request) {
                    return $query->where('tenant_id', $request->user()->tenant_id);
                })->ignore($product->id)
            ],
            'name' => 'string',
            'category' => 'string',
            'brand' => 'nullable|string',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'cost_price' => 'numeric|min:0',
            'selling_price' => 'numeric|min:0',
            'stock' => 'integer|min:0',
            'min_stock' => 'integer|min:0',
            'is_active' => 'boolean',
        ]);

        $product->update($validated);
        return response()->json($product);
    }

    public function destroy(Request $request, $id)
    {
        if ($request->user()->role === 'employee') {
            return response()->json(['message' => 'Acción no permitida.'], 403);
        }

        $product = Product::findOrFail($id);
        $product->delete();
        return response()->json(['message' => 'Producto eliminado.']);
    }
}
