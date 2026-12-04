<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    protected $fillable = [
        'product_id',
        'erp_variacao_id',
        'name',
        'sku',
        'gtin',
        'price',
        'wholesale_price',
        'stock',
        'is_active',
        'erp_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'erp_variacao_id' => 'integer',
            'price' => 'float',
            'wholesale_price' => 'float',
            'stock' => 'integer',
            'is_active' => 'boolean',
            'erp_updated_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
