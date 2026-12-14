<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'code',
        'codigo_origem',
        'erp_venda_id',
        'erp_codigo',
        'status',
        'erp_sync_status',
        'customer_name',
        'customer_email',
        'customer_phone',
        'customer_document',
        'shipping_address',
        'delivery_type',
        'payment_method',
        'payment_provider',
        'payment_url',
        'subtotal',
        'discount',
        'shipping_cost',
        'total',
        'paid_at',
        'dispatched_at',
    ];

    protected function casts(): array
    {
        return [
            'erp_venda_id' => 'integer',
            'shipping_address' => 'array',
            'subtotal' => 'float',
            'discount' => 'float',
            'shipping_cost' => 'float',
            'total' => 'float',
            'paid_at' => 'datetime',
            'dispatched_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
