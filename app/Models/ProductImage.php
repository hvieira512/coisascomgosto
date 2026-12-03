<?php

namespace App\Models;

use App\Models\Concerns\MeasuredOnSave;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A photograph of one colourway of a piece.
 *
 * Removing one sets deleted_at and leaves the file: the owners' only copy of a
 * photograph may be the one they uploaded from a phone. `model:prune` drops the
 * row after 30 days, and `app:sweep` is the only thing that deletes the file,
 * after a grace period of its own.
 */
class ProductImage extends Model
{
    use MassPrunable, MeasuredOnSave, SoftDeletes;

    public $timestamps = false;

    protected $fillable = ['product_id', 'variant_id', 'url', 'alt', 'position', 'width', 'height'];

    public function prunable(): Builder
    {
        return static::onlyTrashed()->where('deleted_at', '<=', now()->subDays(30));
    }
}
