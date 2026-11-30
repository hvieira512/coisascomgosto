<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;

/** The accounts. Every endpoint needs a signed-in caller. */
class UserController extends Controller
{
    public function index(Request $request): array
    {
        return $this->pageOf($request, User::query()->orderBy('id'), 'users', UserResource::class, ['username']);
    }

    public function show(int $user): UserResource
    {
        return new UserResource($this->findOr404(User::class, $user, 'User'));
    }
}
