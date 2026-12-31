<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\User\MemberUserResource;
use App\Imports\StaffImport;
use App\Models\Department;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\StaffProvisioningService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;

class StaffUserController extends Controller
{
    public function __construct(private StaffProvisioningService $staff) {}

    public function index(): Response
    {
        Gate::authorize('viewAny', User::class);

        return Inertia::render('Admin/Staff', [
            'staff' => User::whereHas('roles', fn ($role) => $role->whereIn('name', User::STAFF_ROLES))
                ->with('roles')
                ->orderBy('name')
                ->paginate(30)
                // The admin needs the address, which no resource of other users carries.
                ->through(fn (User $user) => (new MemberUserResource($user))->resolve() + [
                    'email'            => $user->email,
                    'roles'            => $user->roles->pluck('name'),
                    'study_program_id' => $user->study_program_id,
                    'department_id'    => $user->department_id,
                    'linked'           => $user->google_id !== null,
                    'can'              => ['update' => Gate::allows('update', $user)],
                ]),
            'studyPrograms' => StudyProgram::orderBy('code')->get(['id', 'code', 'name']),
            'departments'   => Department::orderBy('code')->get(['id', 'code', 'name']),
            'roleOptions'   => User::STAFF_ROLES,
            'domain'        => config('services.google.staff_domain'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        DB::transaction(fn () => $this->staff->save($request->only($this->fields())));

        return back()->with('success', 'Staff account created. It is linked at the first Google sign-in.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        DB::transaction(fn () => $this->staff->save($request->only($this->fields()), $user));

        return back()->with('success', 'Staff account updated.');
    }

    public function import(Request $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120']]);

        $import = new StaffImport($this->staff);

        try {
            DB::transaction(fn () => Excel::import($import, $request->file('file')));
        } catch (\DomainException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return back()
            ->with('success', "{$import->importedCount()} staff accounts created, {$import->skippedCount()} already existed.")
            ->with('rejected', $import->rejected());
    }

    private function fields(): array
    {
        return ['name', 'email', 'roles', 'study_program_id', 'department_id'];
    }
}
