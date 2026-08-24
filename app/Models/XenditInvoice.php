<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class XenditInvoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'xendit_id',
        'status',
        'payment_method',
        'amount',
        'invoice_url',
        'payload',
        'paid_at',
        'expires_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'paid_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
