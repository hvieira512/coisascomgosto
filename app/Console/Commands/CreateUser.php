<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * The only way an account is made: every account can rewrite the whole
 * catalogue, so none comes from the open web. The password is prompted for, so
 * it stays out of the shell history.
 */
class CreateUser extends Command
{
    protected $signature = 'app:create-user {username}';

    protected $description = 'Create an account for the dashboard';

    public function handle(): void
    {
        $username = (string) $this->argument('username');
        $email = (string) $this->ask('E-mail (used for the account only; nothing is sent)');
        $password = (string) $this->secret('Password');
        $repeat = (string) $this->secret('Repeat the password');

        // The password is long because the account can rewrite the whole
        // catalogue, and the login lockout is the only other thing standing
        // between it and a guess.
        $validator = Validator::make(
            ['username' => $username, 'email' => $email, 'password' => $password, 'password_confirmation' => $repeat],
            [
                'username' => ['required', 'max:80', 'unique:users'],
                'email' => ['required', 'email:filter', 'max:190', 'unique:users'],
                'password' => ['required', 'min:12', 'confirmed'],
            ],
        );
        if ($validator->fails()) {
            $this->fail($validator->errors()->first());
        }

        User::create(['username' => $username, 'email' => $email, 'password' => $password]);
        $this->info("Account created: {$username}");
    }
}
