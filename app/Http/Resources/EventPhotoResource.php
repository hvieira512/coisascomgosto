<?php

namespace App\Http\Resources;

use App\Models\EventPhoto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin EventPhoto */
class EventPhotoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'url' => $this->url, 'position' => $this->position];
    }
}
