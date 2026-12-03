<?php

namespace App\Models;

use App\Support\Uploads;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A photograph of an event. Removed like a piece's: the row is marked, the file waits for `app:sweep`. */
class EventPhoto extends Model
{
    use SoftDeletes;

    public $timestamps = false;

    protected $fillable = ['event_id', 'url', 'alt', 'position', 'width', 'height'];

    protected static function booted(): void
    {
        // Measured once, here, so the viewer can lay it out without downloading it first.
        static::saving(function (self $photo) {
            if ($photo->isDirty('url') && ! $photo->isDirty(['width', 'height'])) {
                [$photo->width, $photo->height] = Uploads::size($photo->url);
            }
        });
    }
}
