<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One piece offered in one colour set. */
class ProductVariant extends Model
{
    public $timestamps = false;

    protected $fillable = ['product_id', 'color_set_id'];

    public function colorSet(): BelongsTo
    {
        return $this->belongsTo(ColorSet::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class, 'variant_id')->orderBy('position')->orderBy('id');
    }
}
