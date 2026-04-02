<?php

namespace App\Traits;

use App\Models\Scopes\TenantScope;
use App\Models\Tenant;

trait BelongsToTenant
{
    protected static function bootBelongsToTenant()
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function ($model) {
            if (!$model->tenant_id) {
                if (function_exists('tenancy') && tenancy()->initialized) {
                    $model->tenant_id = tenant('id');
                } elseif (auth()->check() && auth()->user()->tenant_id !== null) {
                    $model->tenant_id = auth()->user()->tenant_id;
                }
            }
        });
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}
