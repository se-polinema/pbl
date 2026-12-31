<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\ReferenceSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Creates the break-glass admin, or resets its password (SEC-1b). This is the
 * only way to do either: no seeder outside development and no mail.
 */
class CreateAdminCommand extends Command
{
    protected $signature = 'admin:create {email : Address of the break-glass administrator} {--name=Administrator}';

    protected $description = 'Create the break-glass admin account or reset its password';

    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));

        if (Validator::make(['email' => $email], ['email' => 'required|email|max:255'])->fails()) {
            $this->error('That is not an email address.');

            return self::FAILURE;
        }

        $user = User::withTrashed()->where('email', $email)->first();

        if ($user && ! $user->hasRole('admin')) {
            $this->error('This address belongs to an account that is not an administrator.');

            return self::FAILURE;
        }

        if (! $user && $this->otherAdminExists($email)) {
            $this->error('A break-glass administrator already exists. Run this command with its address to reset it.');

            return self::FAILURE;
        }

        $password = (string) $this->secret('Password (hidden, at least 12 characters)');
        $repeat   = (string) $this->secret('Repeat the password');

        $validator = Validator::make(
            ['password' => $password, 'password_confirmation' => $repeat],
            ['password' => ['required', 'confirmed', Password::min(12)]],
        );

        if ($validator->fails()) {
            $this->error($validator->errors()->first('password'));

            return self::FAILURE;
        }

        $this->callSilently('db:seed', ['--class' => ReferenceSeeder::class, '--force' => true]);

        $user ??= new User(['email' => $email, 'name' => $this->option('name')]);
        $user->forceFill([
            'password'          => $password,
            'remember_token'    => Str::random(60),
            'email_verified_at' => $user->email_verified_at ?? now(),
            'deleted_at'        => null,
        ])->save();
        $user->assignRole('admin');

        activity()->performedOn($user)->log('admin password set by command');
        $this->info("Administrator {$email} is ready. Sign in at ".route('login.partner'));

        return self::SUCCESS;
    }

    private function otherAdminExists(string $email): bool
    {
        return User::whereHas('roles', fn ($role) => $role->where('name', 'admin'))
            ->whereNotNull('password')
            ->where('email', '!=', $email)
            // The demo admin of a development database does not count.
            ->when(app()->environment(['local', 'testing']), fn ($q) => $q->where('email', 'not like', '%@'.User::DEMO_DOMAIN))
            ->exists();
    }
}
