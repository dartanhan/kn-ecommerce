<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CategoryErpMapping extends Model
{
    protected $fillable = [
        'category_id',
        'erp_taxonomia_no_id',
        'erp_nome',
        'erp_nivel',
    ];

    protected function casts(): array
    {
        return [
            'erp_taxonomia_no_id' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
