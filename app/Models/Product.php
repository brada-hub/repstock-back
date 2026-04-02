<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;

class Product extends Model
{
    use HasUuids;
    use BelongsToTenant;

    protected $fillable = [
        'internal_code', 
        'name', 
        'category', 
        'brand', 
        'supplier_id', 
        'cost_price', 
        'selling_price', 
        'stock', 
        'min_stock', 
        'is_active',
        // Catalog fields
        'external_k_type',
        'vin_index',
        'oe_code',
        'aftermarket_codes'
    ];

    protected $casts = [
        'aftermarket_codes' => 'array',
    ];

    protected $appends = ['margin'];

    public function getMarginAttribute()
    {
        if ($this->cost_price <= 0) return 100;
        return round((($this->selling_price - $this->cost_price) / $this->cost_price) * 100, 2);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }
}
