<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EventPhotoResource;
use App\Models\Event;
use App\Models\EventPhoto;
use App\Support\Uploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Photographs of an event, shown with it on the home page. */
class EventPhotoController extends Controller
{
    /** Upload one; it goes after the others. */
    public function upload(Request $request, int $event): JsonResponse
    {
        $this->findOr404(Event::class, $event, 'Event');
        $data = $request->validate(['file' => ['required', 'file']]);
        $url = Uploads::save($data['file'], Uploads::EVENTS);

        $photo = EventPhoto::create([
            'event_id' => $event,
            'url' => $url,
            'position' => (int) EventPhoto::where('event_id', $event)->max('position') + 1,
        ]);

        return (new EventPhotoResource($photo->refresh()))->response()->setStatusCode(201);
    }

    /** Put the event's photographs in the order of `ids`, which must name every one of them. */
    public function order(Request $request, int $event): array
    {
        $this->findOr404(Event::class, $event, 'Event');
        $ids = $this->payload($request, ['ids' => ['required', 'list'], 'ids.*' => ['integer:strict', 'distinct']])['ids'];

        $photos = EventPhoto::where('event_id', $event)->get()->keyBy('id');
        if (count($ids) !== $photos->count() || $photos->keys()->diff($ids)->isNotEmpty()) {
            throw ValidationException::withMessages(['ids' => "ids must list every photograph of event #{$event}"]);
        }
        foreach ($ids as $position => $id) {
            $photos[$id]->update(['position' => $position]);
        }

        return ['photos' => EventPhotoResource::collection($photos->sortBy('position')->values())->resolve()];
    }

    /** Marks it removed. The row and the file both stay until the sweep. */
    public function destroy(int $event, int $photo): EventPhotoResource
    {
        $row = EventPhoto::where(['id' => $photo, 'event_id' => $event])->first()
            ?? $this->fail(404, "Photo #{$photo} does not belong to event #{$event}");
        $row->delete();

        return new EventPhotoResource($row);
    }
}
