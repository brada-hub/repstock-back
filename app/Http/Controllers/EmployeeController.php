<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        // Solo Owner
        if ($request->user()->role !== 'owner') {
            return response()->json(['message' => 'Solo el dueño puede ver a los empleados.'], 403);
        }

        $employees = User::where('tenant_id', $request->user()->tenant_id)
            ->where('role', 'employee')
            ->get(['id', 'name', 'email', 'created_at']);

        return response()->json($employees);
    }

    public function store(Request $request)
    {
        if ($request->user()->role !== 'owner') {
            return response()->json(['message' => 'Solo el dueño puede registrar empleados.'], 403);
        }

        $tenant = Tenant::findOrFail($request->user()->tenant_id);
        
        // PAYWALL GUARD (Lógica de Suscripción)
        $employeeCount = User::where('tenant_id', $tenant->id)->where('role', 'employee')->count();
        if ($tenant->plan === 'basic' && $employeeCount >= 1) {
            return response()->json([
                'error' => 'paywall',
                'message' => 'Tu plan Básico solo permite 1 cajero/empleado (total 2 usuarios). Haz upgrade a PRO.'
            ], 403);
        }

        if ($tenant->plan === 'pro' && $employeeCount >= 4) {
            return response()->json([
                'error' => 'paywall',
                'message' => 'El plan Pro actual permite hasta 5 usuarios en total (1 administrador + 4 empleados).'
            ], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
        ]);

        $employee = User::create([
            'tenant_id' => $tenant->id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'employee'
        ]);

        return response()->json($employee, 201);
    }

    public function destroy(Request $request, $id)
    {
        if ($request->user()->role !== 'owner') {
            return response()->json(['message' => 'No autorizado.'], 403);
        }

        $employee = User::where('tenant_id', $request->user()->tenant_id)
            ->where('role', 'employee')
            ->findOrFail($id);

        $employee->delete();
        return response()->json(['message' => 'Empleado eliminado.']);
    }
}
