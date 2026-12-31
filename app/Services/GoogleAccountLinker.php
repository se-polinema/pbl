<?php

namespace App\Services;

use App\Enums\AuthProvider;
use App\Models\User;

/**
 * Decides which account a Google sign-in belongs to (SEC-2 to SEC-6). It only
 * ever links to a row an admin created; it never creates one.
 */
class GoogleAccountLinker
{
    /**
     * @param array<string, mixed> $claims the claims Google returned for the signed-in account
     *
     * @throws \DomainException with a message for the user
     */
    public function link(string $googleId, string $email, array $claims, ?string $avatar = null): User
    {
        $email  = strtolower($email);
        $domain = strtolower((string) config('services.google.staff_domain'));

        $verified = in_array($claims['email_verified'] ?? null, [true, 'true'], true);

        if ($googleId === '' || ! $verified || ($claims['hd'] ?? null) !== $domain || ! str_ends_with($email, '@'.$domain)) {
            throw new \DomainException("Only verified @{$domain} staff accounts can sign in with Google.");
        }

        $user = User::where('google_id', $googleId)->first() ?? $this->preCreated($email);

        if (! $user || ! $this->isStaffOnly($user)) {
            throw new \DomainException('No staff account is ready for this Google account. Contact an administrator.');
        }

        $user->forceFill([
            'google_id'         => $googleId,
            'avatar'            => $avatar,
            'auth_provider'     => AuthProvider::Google,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        return $user;
    }

    /** A row without password and without a link: nobody has ever been able to sign in to it. */
    private function preCreated(string $email): ?User
    {
        return User::where('email', $email)->whereNull('password')->whereNull('google_id')->first();
    }

    private function isStaffOnly(User $user): bool
    {
        return $user->hasAnyRole(User::STAFF_ROLES) && ! $user->hasAnyRole(['student', 'industry_partner']);
    }
}
