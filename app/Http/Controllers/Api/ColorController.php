<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\Paginates;
use App\Http\Controllers\Controller;
use App\Http\Requests\ColorRequest;
use App\Http\Resources\ColorResource;
use App\Models\Color;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** The single colours colour sets are built from. */
class ColorController extends Controller
{
    use Paginates;

    /** List colours, searched by name with ?q=. */
    public function index(Request $request): array
    {
        return $this->pageOf($request, Color::query()->orderBy('id'), 'colors', ColorResource::class);
    }

    public function store(ColorRequest $request): JsonResponse
    {
        return (new ColorResource(Color::create($request->validated())))->response()->setStatusCode(201);
    }

    public function show(Color $color): ColorResource
    {
        return new ColorResource($color);
    }

    public function update(ColorRequest $request, Color $color): ColorResource
    {
        $color->update($request->replacement());

        return new ColorResource($color);
    }

    /** A set must keep at least one colour, so one still in a set is taken out of it first. */
    public function destroy(Color $color): ColorResource
    {
        $sets = DB::table('color_set_colors')->where('color_id', $color->id)->count();
        if ($sets) {
            abort(409, $sets.($sets === 1 ? ' colour set still uses' : ' colour sets still use').' this colour. Remove it from them first.');
        }

        $color->delete();

        return new ColorResource($color);
    }
}
