<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ColorResource;
use App\Models\Color;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The single colours colour sets are built from. */
class ColorController extends Controller
{
    private const RULES = ['name' => ['required', 'string', 'max:80'], 'hex' => ['sometimes', 'string', 'max:9']];

    /** List colours, searched by name with ?q=. */
    public function index(Request $request): array
    {
        return $this->pageOf($request, Color::query()->orderBy('id'), 'colors', ColorResource::class);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->payload($request, self::RULES);

        return (new ColorResource(Color::create($data)))->response()->setStatusCode(201);
    }

    public function show(Color $color): ColorResource
    {
        return new ColorResource($color);
    }

    public function update(Request $request, Color $color): ColorResource
    {
        $data = $this->payload($request, self::RULES);

        $color->update(['name' => $data['name'], 'hex' => $data['hex'] ?? null]);

        return new ColorResource($color);
    }

    /** Any colour set that used it loses it from its swatches. */
    public function destroy(Color $color): ColorResource
    {
        $color->delete();

        return new ColorResource($color);
    }
}
