<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\Paginates;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;

/** The accounts. Every endpoint needs a signed-in caller. */
class UserController extends Controller
{
    use Paginates;

    public function index(Request $request): array
    {
        return $this->pageOf($request, User::query()->orderBy('id'), 'users', UserResource::class, ['username']);
    }

    public function show(User $user): UserResource
    {
        return new UserResource($user);
    }
}
