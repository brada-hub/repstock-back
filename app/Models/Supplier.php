<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;

class Supplier extends Model
{
    use HasUuids;
    use BelongsToTenant;
    protected $fillable = ['name', 'contact_name', 'phone', 'email', 'notes'];

    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
