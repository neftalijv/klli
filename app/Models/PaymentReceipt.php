<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentReceipt extends Model
{
    protected $fillable = [
        'community_id',
        'payment_id',
        'folio',
        'receipt_period',
        'sequence',
        'issued_at',
        'verification_uuid',
        'total',
        'pdf_path',
        'snapshot',
    ];

    protected $casts = [
        'issued_at' => 'datetime',
        'total' => 'decimal:2',
        'snapshot' => 'array',
    ];

    public function community(): BelongsTo
    {
        return $this->belongsTo(Community::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
