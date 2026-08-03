<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditLineChange extends Model
{
    protected $fillable = [
        'company_id',
        'customer_id',
        'user_id',
        'action',
        'adjustment_amount',
        'previous_used_amount',
        'new_used_amount',
        'credit_limit',
        'due_date',
        'description',
    ];

    protected $casts = [
        'adjustment_amount' => 'decimal:2',
        'previous_used_amount' => 'decimal:2',
        'new_used_amount' => 'decimal:2',
        'credit_limit' => 'decimal:2',
        'due_date' => 'date',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
