<?php

namespace App\Models;

use App\Enums\ReturnStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderReturn extends Model
{
    use HasFactory;

    protected $table = 'returns';

    protected $fillable = [
        'order_item_id',
        'reason',
        'status',
        'refund_amount',
        'seller_note',
        'decided_at',
    ];

    protected $casts = [
        'refund_amount' => 'decimal:2',
        'decided_at' => 'datetime',
    ];

    public function statusEnum(): ReturnStatus
    {
        return ReturnStatus::from($this->status);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }
}
