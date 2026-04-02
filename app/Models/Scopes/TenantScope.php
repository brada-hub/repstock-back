<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model)
    {
        // 1. Integración con stancl/tenancy: Si el tenant fue inicializado globalmente y está en memoria
        if (function_exists('tenancy') && tenancy()->initialized) {
            $builder->where($model->getTable() . '.tenant_id', tenant('id'));
            return;
        }

        // 2. Fallback clásico de Auth (Para APIs donde el Middleware de tenancy quizá falte)
        if (Auth::check()) {
            $user = Auth::user();
            
            // Los Superadmins pueden ver los datos de TODOS los tenants
            if ($user->role !== 'superadmin' && $user->tenant_id !== null) {
                $builder->where($model->getTable() . '.tenant_id', $user->tenant_id);
            }
        }
    }
}
