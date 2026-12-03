<?php

namespace App\Models;

use App\Models\Concerns\MeasuredOnSave;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A photograph of an event. Removed like a piece's: the row is marked, the file waits for `app:sweep`. */
class EventPhoto extends Model
{
    use MassPrunable, MeasuredOnSave, SoftDeletes;

    public $timestamps = false;

    protected $fillable = ['event_id', 'url', 'alt', 'position', 'width', 'height'];

    public function prunable(): Builder
    {
        return static::onlyTrashed()->where('deleted_at', '<=', now()->subDays(30));
    }
}
