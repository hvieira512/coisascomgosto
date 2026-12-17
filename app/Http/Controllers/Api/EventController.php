<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\Paginates;
use App\Http\Controllers\Controller;
use App\Http\Requests\EventRequest;
use App\Http\Resources\EventResource;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The fairs, markets and shows the workshop took part in. */
class EventController extends Controller
{
    use Paginates;

    /** List events, most recent first, searched by name or location with ?q=. */
    public function index(Request $request): array
    {
        return $this->pageOf($request, Event::query()->orderByDesc('starts_on')->orderByDesc('id'),
            'events', EventResource::class, ['name', 'location']);
    }

    public function store(EventRequest $request): JsonResponse
    {
        $event = Event::create($request->validated());

        return (new EventResource($event->refresh()))->response()->setStatusCode(201);
    }

    public function show(Event $event): EventResource
    {
        return new EventResource($event->load('photos'));
    }

    public function update(EventRequest $request, Event $event): EventResource
    {
        $event->update($request->replacement());

        return new EventResource($event->refresh());
    }

    public function destroy(Event $event): EventResource
    {
        $event->delete();

        return new EventResource($event);
    }
}
