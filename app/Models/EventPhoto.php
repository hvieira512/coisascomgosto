<?php

namespace App\Models;

use App\Models\Concerns\MeasuredOnSave;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A photograph of an event. Removed like a piece's: the row is marked, the file waits for `app:sweep`. */
class EventPhoto extends Model
{
    use MeasuredOnSave, SoftDeletes;

    public $timestamps = false;

    protected $fillable = ['event_id', 'url', 'alt', 'position', 'width', 'height'];
}
