<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Offline substitute for Google sign-in, for `local` and `testing` only and off
 * unless DEMO_GOOGLE_LOGIN is set. Addresses at the staff domain go through the
 * same linking rules as real Google. Seeded demo staff (@demo.test), who have a
 * password and could never be linked, are signed in without changing their row.
 */
class DemoGoogleSignIn
{
    public function __construct(private GoogleAccountLinker $linker)
    {
    }

    public function enabled(): bool
    {
        return app()->environment(['local', 'testing']) && config('demo.google_login') === true;
    }

    /** @return Collection<int, array{name: string, email: string}> accounts worth offering */
    public function accounts(): Collection
    {
        $staffDomain = strtolower((string) config('services.google.staff_domain'));

        return User::role(User::STAFF_ROLES)
            ->where(fn ($query) => $query
                ->where('email', 'like', '%@'.User::DEMO_DOMAIN)
                ->orWhere(fn ($query) => $query->where('email', 'like', '%@'.$staffDomain)->whereNull('password')))
            ->orderBy('email')
            ->get(['id', 'name', 'email'])
            ->map(fn (User $user) => ['name' => $user->name, 'email' => $user->email])
            ->values();
    }

    /** @throws \DomainException when the address may not sign in */
    public function resolve(string $email): User
    {
        $email = strtolower($email);

        if (str_ends_with($email, '@'.User::DEMO_DOMAIN)) {
            $user = User::where('email', $email)->first();

            if ($user && $user->hasAnyRole(User::STAFF_ROLES) && ! $user->hasAnyRole(['student', 'industry_partner'])) {
                return $user;
            }

            throw new \DomainException('No staff account is ready for this Google account. Contact an administrator.');
        }

        return $this->linker->link('demo-google-'.sha1($email), $email, [
            'email_verified' => true,
            'hd'             => substr(strrchr($email, '@'), 1),
        ]);
    }
}
