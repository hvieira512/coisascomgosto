<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EventResource;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The fairs, markets and shows the workshop took part in. */
class EventController extends Controller
{
    private const RULES = [
        'name' => ['required', 'string', 'max:180'],
        'location' => ['sometimes', 'string', 'max:180'],
        'description' => ['sometimes', 'string', 'max:5000'],
        'starts_on' => ['required', 'string', 'date_format:Y-m-d'],
        'ends_on' => ['sometimes', 'filled', 'string', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
        'url' => ['sometimes', 'string', 'max:500', 'url:http,https'],
    ];

    /** List events, most recent first, searched by name or location with ?q=. */
    public function index(Request $request): array
    {
        return $this->pageOf($request, Event::query()->orderByDesc('starts_on')->orderByDesc('id'),
            'events', EventResource::class, ['name', 'location']);
    }

    public function store(Request $request): JsonResponse
    {
        $event = Event::create($this->payload($request, self::RULES));

        return (new EventResource($event->refresh()))->response()->setStatusCode(201);
    }

    public function show(Event $event): EventResource
    {
        return new EventResource($event->load('photos'));
    }

    public function update(Request $request, Event $event): EventResource
    {
        $event->update($this->replacement($request, self::RULES));

        return new EventResource($event->refresh());
    }

    public function destroy(Event $event): EventResource
    {
        $event->delete();

        return new EventResource($event);
    }
}
