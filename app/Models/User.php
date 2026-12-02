<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Hash;

class User extends Authenticatable
{
    public $timestamps = false;

    protected $fillable = ['username', 'email', 'password'];

    protected $hidden = ['password'];

    protected $rememberTokenName = false;

    protected function casts(): array
    {
        return ['created_at' => 'datetime', 'token_version' => 'integer', 'password' => 'hashed'];
    }

    public function checkPassword(string $password): bool
    {
        return Hash::check($password, $this->password);
    }
}
