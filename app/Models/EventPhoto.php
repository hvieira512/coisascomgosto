<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A photograph of an event. Removed like a piece's: the row is marked, the file waits for `app:sweep`. */
class EventPhoto extends Model
{
    use SoftDeletes;

    public $timestamps = false;

    protected $fillable = ['event_id', 'url', 'alt', 'position'];
}
