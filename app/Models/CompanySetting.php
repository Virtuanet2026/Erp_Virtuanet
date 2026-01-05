<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanySetting extends Model
{
    protected $fillable = [
        'company_id',
        'logo',
        'business_name',
        'ruc',
        'address',
        'phone',
        'email',
        'website',
        'tax_rate',
        'tax_included',
        'invoice_series',
        'invoice_number',
        'ticket_series',
        'ticket_number',
        'quotation_series',
        'quotation_number',
        'purchase_series',
        'purchase_number',
        'default_currency',
        'exchange_rate',
        'payment_methods',
        'low_stock_alert',
        'low_stock_threshold',
        'allow_negative_stock',
        'multi_warehouse',
        'last_backup_at',
        'backup_frequency',
    ];

    protected $casts = [
        'payment_methods' => 'array',
        'tax_rate' => 'decimal:2',
        'exchange_rate' => 'decimal:4',
        'tax_included' => 'boolean',
        'low_stock_alert' => 'boolean',
        'allow_negative_stock' => 'boolean',
        'multi_warehouse' => 'boolean',
        'last_backup_at' => 'datetime',
    ];

    // Relaciones
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    // Métodos auxiliares
    public function getNextInvoiceNumber(): string
    {
        return $this->invoice_series . '-' . str_pad($this->invoice_number, 8, '0', STR_PAD_LEFT);
    }

    public function getNextTicketNumber(): string
    {
        return $this->ticket_series . '-' . str_pad($this->ticket_number, 8, '0', STR_PAD_LEFT);
    }

    public function getNextQuotationNumber(): string
    {
        return $this->quotation_series . '-' . str_pad($this->quotation_number, 8, '0', STR_PAD_LEFT);
    }

    public function getNextPurchaseNumber(): string
    {
        return $this->purchase_series . '-' . str_pad($this->purchase_number, 8, '0', STR_PAD_LEFT);
    }

    public function incrementInvoiceNumber(): void
    {
        $this->increment('invoice_number');
    }

    public function incrementTicketNumber(): void
    {
        $this->increment('ticket_number');
    }

    public function incrementQuotationNumber(): void
    {
        $this->increment('quotation_number');
    }

    public function incrementPurchaseNumber(): void
    {
        $this->increment('purchase_number');
    }
}
