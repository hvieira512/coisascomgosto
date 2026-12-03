<?php

namespace App\Models\Concerns;

use App\Support\Uploads;

trait MeasuredOnSave
{
    // Measured once, here, so the viewer can lay it out without downloading it first.
    protected static function bootMeasuredOnSave(): void
    {
        static::saving(function (self $photo) {
            if ($photo->isDirty('url') && ! $photo->isDirty(['width', 'height'])) {
                [$photo->width, $photo->height] = Uploads::size($photo->url);
            }
        });
    }
}
