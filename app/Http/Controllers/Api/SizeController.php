<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\Paginates;
use App\Http\Controllers\Controller;
use App\Http\Requests\SizeRequest;
use App\Http\Resources\SizeResource;
use App\Models\Size;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The sizes pieces come in. A piece may name one as its default and list the
 * ones it is available in; with none listed it is sold only in its default.
 */
class SizeController extends Controller
{
    use Paginates;

    /** List sizes in display order, searched by name with ?q=. */
    public function index(Request $request): array
    {
        return $this->pageOf($request, Size::query()->orderBy('position')->orderBy('id'), 'sizes', SizeResource::class);
    }

    public function store(SizeRequest $request): JsonResponse
    {
        $data = $request->validated();

        $size = Size::create(['name' => $data['name'], 'position' => $data['position'] ?? 0]);

        return (new SizeResource($size->refresh()))->response()->setStatusCode(201);
    }

    public function show(Size $size): SizeResource
    {
        return new SizeResource($size);
    }

    public function update(SizeRequest $request, Size $size): SizeResource
    {
        $data = $request->validated();

        $size->update(['name' => $data['name'], 'position' => $data['position'] ?? 0]);

        return new SizeResource($size);
    }

    /** Pieces listing it lose it, and a piece using it as its default has none. */
    public function destroy(Size $size): SizeResource
    {
        $size->delete();

        return new SizeResource($size);
    }
}
