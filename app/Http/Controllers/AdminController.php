<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function dashboard()
    {
        $totalTenants = Tenant::count();
        $activeTenants = Tenant::where('is_active', true)->count();
        $basicPlan = Tenant::where('plan', 'basic')->count();
        $proPlan = Tenant::where('plan', 'pro')->count();

        return response()->json([
            'metrics' => [
                'total' => $totalTenants,
                'active' => $activeTenants,
                'basic' => $basicPlan,
                'pro' => $proPlan,
            ],
            'recent_tenants' => Tenant::with('users')->orderBy('created_at', 'desc')->take(10)->get(),
        ]);
    }

    public function getTenants()
    {
        return response()->json(Tenant::with('users')->get());
    }

    public function toggleTenantStatus(Request $request, $id)
    {
        $tenant = Tenant::findOrFail($id);
        $tenant->is_active = !$tenant->is_active;
        $tenant->save();

        return response()->json([
            'message' => 'Estado de la tienda actualizado.',
            'tenant' => $tenant
        ]);
    }

    public function extendTrial(Request $request, $id)
    {
        $tenant = Tenant::findOrFail($id);
        $days = $request->input('days', 14); // por defecto 14 días adicionales

        $tenant->trial_ends_at = ($tenant->trial_ends_at && $tenant->trial_ends_at->isFuture()) 
            ? $tenant->trial_ends_at->addDays($days) 
            : now()->addDays($days);
            
        $tenant->save();

        return response()->json([
            'message' => 'Renovación de prueba de '.$days.' días exitosa.',
            'tenant' => $tenant
        ]);
    }
}
