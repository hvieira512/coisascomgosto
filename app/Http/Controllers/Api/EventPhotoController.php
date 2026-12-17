<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\EventPhotoOrderRequest;
use App\Http\Requests\PhotoUploadRequest;
use App\Http\Resources\EventPhotoResource;
use App\Models\Event;
use App\Models\EventPhoto;
use App\Support\Uploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/** Photographs of an event, shown with it on the home page. */
class EventPhotoController extends Controller
{
    /** Upload one; it goes after the others. */
    public function upload(PhotoUploadRequest $request, Event $event): JsonResponse
    {
        $url = Uploads::save($request->validated('file'), Uploads::EVENTS);

        $photo = EventPhoto::create([
            'event_id' => $event->id,
            'url' => $url,
            'position' => (int) EventPhoto::where('event_id', $event->id)->max('position') + 1,
        ]);

        return (new EventPhotoResource($photo->refresh()))->response()->setStatusCode(201);
    }

    /** Put the event's photographs in the order of `ids`, which must name every one of them. */
    public function order(EventPhotoOrderRequest $request, Event $event): array
    {
        $ids = $request->validated('ids');
        $photos = $request->photos();
        DB::transaction(function () use ($ids, $photos) {
            foreach ($ids as $position => $id) {
                $photos[$id]->update(['position' => $position]);
            }
        });

        return ['photos' => EventPhotoResource::collection($photos->sortBy('position')->values())->resolve()];
    }

    /** Marks it removed. The row and the file both stay until the sweep. */
    public function destroy(Event $event, EventPhoto $photo): EventPhotoResource
    {
        $photo->delete();

        return new EventPhotoResource($photo);
    }
}
