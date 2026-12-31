<?php

namespace App\Services;

use App\Enums\AuthProvider;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Staff accounts an admin pre-creates for Google sign-in (SEC-5): no password,
 * an explicit role and the program or department that role is scoped to.
 */
class StaffProvisioningService
{
    private const PROGRAM_ROLES = ['program_coordinator', 'kaprodi'];

    private const DEPARTMENT_ROLES = ['kajur'];

    /**
     * Creates an account, or updates the one given. The address of a linked
     * account stays as it is.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function save(array $data, ?User $account = null): User
    {
        if (isset($data['email'])) {
            $data['email'] = Str::lower(trim((string) $data['email']));
        }

        if ($account && ($account->google_id !== null || ($data['email'] ?? null) === $account->email)) {
            unset($data['email']);
        }

        $valid = Validator::make($data, $this->rules($data, $account))->validate();

        $account ??= new User(['password' => null, 'auth_provider' => AuthProvider::Google]);
        $account->fill(Arr::only($valid, ['name', 'email']));
        $account->study_program_id = array_intersect($valid['roles'], self::PROGRAM_ROLES) ? (int) $valid['study_program_id'] : null;
        $account->department_id = array_intersect($valid['roles'], self::DEPARTMENT_ROLES) ? (int) $valid['department_id'] : null;
        $account->save();
        $account->syncRoles($valid['roles']);

        activity()->performedOn($account)->withProperties(['roles' => $valid['roles']])->log('staff roles set');

        return $account;
    }

    private function rules(array $data, ?User $account): array
    {
        $roles = (array) ($data['roles'] ?? []);
        $domain = config('services.google.staff_domain');

        return [
            'name'  => ['required', 'string', 'max:255'],
            'email' => [$account ? 'sometimes' : 'required', 'string', 'email', 'max:255', "ends_with:@{$domain}", Rule::unique(User::class)->ignore($account)],
            'roles'   => ['required', 'array', 'min:1'],
            'roles.*' => ['string', 'distinct', Rule::in(User::STAFF_ROLES)],
            'study_program_id' => [Rule::requiredIf((bool) array_intersect($roles, self::PROGRAM_ROLES)), 'nullable', 'integer', Rule::exists('study_programs', 'id')->withoutTrashed()],
            'department_id'    => [Rule::requiredIf((bool) array_intersect($roles, self::DEPARTMENT_ROLES)), 'nullable', 'integer', Rule::exists('departments', 'id')->withoutTrashed()],
        ];
    }
}
