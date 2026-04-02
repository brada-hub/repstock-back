<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

use Illuminate\Database\Eloquent\Model;

class Tenant extends Model
{
    use HasUuids;
    protected $fillable = ['name', 'plan', 'is_active', 'trial_ends_at', 'subscription_ends_at'];

    protected $casts = [
        'is_active' => 'boolean',
        'trial_ends_at' => 'datetime',
        'subscription_ends_at' => 'datetime',
    ];

    public function hasValidSubscription()
    {
        // Si el plan es basico (gratuito) siempre "valido" para sus limites basicos. Pero si es Pro,
        // depende de trial o subscription? Wait... the logic says: basic is free, pro is paid or trial.
        // Let's refine based on the prompt: 14 days FREE trial of Pro. Then read-only if they don't pay.
        // This implies they either stay on Pro if they pay, or if they don't, they are read-only. Wait, do we downgrade to basic or stay read-only Pro? "Si no pagan: modo lectura".
        
        $now = now();
        if ($this->subscription_ends_at && $this->subscription_ends_at->isFuture()) {
            return true;
        }
        if ($this->trial_ends_at && $this->trial_ends_at->isFuture()) {
            return true;
        }
        return false;
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }
}
