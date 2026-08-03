<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyCashClosure extends Model
{
    protected $fillable = [
        'company_id',
        'user_id',
        'closed_by',
        'closure_number',
        'closure_date',
        'closed_at',
        'sales_count',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'total_sales',
        'collected_amount',
        'pending_amount',
        'payment_breakdown',
        'expected_cash',
        'counted_cash',
        'cash_difference',
        'commission_rate',
        'commission_amount',
        'sales_snapshot',
        'notes',
    ];

    protected $casts = [
        'closure_date' => 'date',
        'closed_at' => 'datetime',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_sales' => 'decimal:2',
        'collected_amount' => 'decimal:2',
        'pending_amount' => 'decimal:2',
        'payment_breakdown' => 'array',
        'expected_cash' => 'decimal:2',
        'counted_cash' => 'decimal:2',
        'cash_difference' => 'decimal:2',
        'commission_rate' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'sales_snapshot' => 'array',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
