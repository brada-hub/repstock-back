<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index()
    {
        return response()->json(Supplier::withCount('products')->orderBy('name')->get());
    }

    public function show($id)
    {
        return response()->json(Supplier::with('products')->findOrFail($id));
    }

    public function store(Request $request)
    {
        if ($request->user()->role === 'employee') {
            return response()->json(['message' => 'Los empleados no pueden crear proveedores.'], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string',
            'contact_name' => 'nullable|string',
            'phone' => 'nullable|string',
            'email' => 'nullable|email',
            'notes' => 'nullable|string',
        ]);

        return response()->json(Supplier::create($validated), 201);
    }

    public function update(Request $request, $id)
    {
        if ($request->user()->role === 'employee') {
            return response()->json(['message' => 'Los empleados no pueden editar proveedores.'], 403);
        }

        $supplier = Supplier::findOrFail($id);

        $validated = $request->validate([
            'name' => 'string',
            'contact_name' => 'nullable|string',
            'phone' => 'nullable|string',
            'email' => 'nullable|email',
            'notes' => 'nullable|string',
        ]);

        $supplier->update($validated);
        return response()->json($supplier);
    }

    public function destroy(Request $request, $id)
    {
        if ($request->user()->role === 'employee') {
            return response()->json(['message' => 'Acción no permitida.'], 403);
        }

        $supplier = Supplier::findOrFail($id);
        $supplier->delete();
        return response()->json(['message' => 'Proveedor eliminado.']);
    }
}
