<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/**
 * One thing a visitor did. Counters only: the table has no column that could
 * hold anything about the person. Read back by App\Support\Analytics.
 */
class StorefrontEvent extends Model
{
    use MassPrunable;

    public $timestamps = false;

    public const KINDS = ['visit', 'view', 'enquiry', 'search', 'filter'];

    protected $fillable = ['kind', 'product_id', 'product_name', 'variant_id', 'facet', 'facet_id'];

    // A filter is recorded by the catalogue's query key and the item's id; the
    // item's name is read when the dashboard asks. Each key's model, and the
    // owners' word for the group. A new facet is one line here.
    public const FACETS = [
        'collection_id' => [Collection::class, 'Coleção'],
        'type_id' => [ProductType::class, 'Tipo'],
        'material_id' => [Material::class, 'Material'],
    ];

    // A year of events plus the window before it, which the dashboard compares
    // against. On MySQL's clock, the one that stamped created_at.
    public function prunable(): Builder
    {
        return static::whereRaw('created_at < NOW() - INTERVAL 400 DAY');
    }
}
