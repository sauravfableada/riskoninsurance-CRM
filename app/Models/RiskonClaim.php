<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiskonClaim extends Model
{
    protected $fillable = ['customer_id', 'policy_id', 'incident_date', 'reference', 'vehicle'];

    protected $casts = ['incident_date' => 'date', 'vehicle' => 'array'];

    public function customer()
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function policy()
    {
        return $this->belongsTo(Policy::class);
    }

    public function entries()
    {
        return $this->hasMany(RiskonClaimEntry::class)->orderByDesc('entry_date')->orderByDesc('id');
    }
}
