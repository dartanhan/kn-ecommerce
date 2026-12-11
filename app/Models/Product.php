<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'category_id',
        'erp_produto_id',
        'name',
        'slug',
        'sku',
        'gtin',
        'subcategory',
        'family',
        'price',
        'wholesale_price',
        'stock',
        'description',
        'specifications',
        'featured',
        'is_new',
        'is_active',
        'lock_image',
        'lock_copy',
        'erp_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'erp_produto_id' => 'integer',
            'price' => 'float',
            'wholesale_price' => 'float',
            'stock' => 'integer',
            'specifications' => 'array',
            'featured' => 'boolean',
            'is_new' => 'boolean',
            'is_active' => 'boolean',
            'lock_image' => 'boolean',
            'lock_copy' => 'boolean',
            'erp_updated_at' => 'datetime',
        ];
    }

    /**
     * Regra única da vitrine: somente produtos ativos e com estoque, vindos do ERP.
     */
    public function scopeStorefront(Builder $query): Builder
    {
        $query->where('is_active', true)->where('stock', '>', 0);

        if (config('catalog.erp_only')) {
            $query->whereNotNull('erp_produto_id');
        }

        return $query;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id');
    }
}
