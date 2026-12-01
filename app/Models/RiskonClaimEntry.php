<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiskonClaimEntry extends Model
{
    protected $fillable = ['entry_date', 'received_date', 'submitted_date', 'status', 'amount', 'notes', 'attachments'];

    protected $casts = [
        'entry_date' => 'date',
        'received_date' => 'date',
        'submitted_date' => 'date',
        'amount' => 'decimal:2',
        'attachments' => 'array',
    ];
}
