<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;

/**
 * A themed grouping such as "Barra da Saia". It gathers colour sets rather than
 * owning them, and reaches a piece only through the colour sets that piece is
 * offered in.
 */
class Collection extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'description', 'image_url'];

    public function colorSets(): BelongsToMany
    {
        return $this->belongsToMany(ColorSet::class, 'collection_color_sets')->orderBy('color_sets.id');
    }

    /**
     * What a response shows beside the row itself.
     *
     * pieces: how many pieces its colour sets reach, each once.
     */
    public function scopeWithDetail(Builder $query): void
    {
        $query->addSelect(['collections.*', 'pieces' => DB::table('collection_color_sets as cs')
            ->join('product_variants as v', 'v.color_set_id', '=', 'cs.color_set_id')
            ->whereColumn('cs.collection_id', 'collections.id')
            ->selectRaw('COUNT(DISTINCT v.product_id)'),
        ]);
    }
}
