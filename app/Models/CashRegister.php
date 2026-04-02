<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;

class CashRegister extends Model
{
    use HasUuids;
    use BelongsToTenant;

    protected $fillable = [
        'user_id', 'initial_balance', 'final_balance', 'status', 'opened_at', 'closed_at'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }
}
