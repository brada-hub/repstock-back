<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;

class CashMovement extends Model
{
    use HasUuids;
    use BelongsToTenant;

    protected $fillable = [
        'cash_register_id', 'user_id', 'type', 'amount', 'description', 'category'
    ];

    public function register()
    {
        return $this->belongsTo(CashRegister::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
