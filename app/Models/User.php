<?php

namespace App\Models;

use App\Support\UuidPivot;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Enums\TeamStatus;
use App\Enums\AuthProvider;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasUuids, HasFactory, Notifiable, SoftDeletes, HasRoles, LogsActivity;

    protected $fillable = [
        'name', 'email', 'password',
        'nim', 'nip', 'google_id',
        'avatar', 'phone', 'auth_provider',
        'study_program_id', 'department_id',
    ];

    /** Roles an admin pre-creates and who sign in with Google only. */
    public const STAFF_ROLES = ['lecturer', 'program_coordinator', 'kaprodi', 'kajur'];

    /** Roles that own an email and password login (D9). */
    public const PASSWORD_ROLES = ['industry_partner', 'admin'];

    /** Reserved domain of the seeded demo accounts. */
    public const DEMO_DOMAIN = 'demo.test';

    /** Personal fields never leave through plain serialization; see Http\Resources\User. */
    protected $hidden = [
        'password', 'remember_token',
        'email', 'nim', 'nip', 'phone', 'google_id', 'auth_provider', 'email_verified_at',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'auth_provider'     => AuthProvider::class,
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        // Explicit, so that a new fillable attribute is not logged by accident.
        // password, remember_token and google_id must never appear here.
        return LogOptions::defaults()->logOnly([
            'name', 'email', 'nim', 'nip', 'avatar', 'phone', 'auth_provider',
            'study_program_id', 'department_id',
        ]);
    }

    /** Whether the account manages its own password: partners and the break-glass admin. */
    public function usesPassword(): bool
    {
        return $this->hasAnyRole(self::PASSWORD_ROLES);
    }

    /** Whether the email and password form accepts this account. */
    public function maySignInWithPassword(): bool
    {
        return $this->usesPassword() || $this->isLocalDemoStaff();
    }

    /**
     * Seeded demo staff have no Google accounts. A developer may let them use the
     * password form; this can never be true outside local and testing.
     */
    private function isLocalDemoStaff(): bool
    {
        return app()->environment(['local', 'testing'])
            && config('demo.staff_login') === true
            && str_ends_with($this->email, '@'.self::DEMO_DOMAIN)
            && $this->hasAnyRole(self::STAFF_ROLES)
            && ! $this->isStudent();
    }

    /** Only partners prove their address by mail; SIAKAD and Google accounts are vouched for. */
    public function hasVerifiedEmail(): bool
    {
        return ! $this->hasRole('industry_partner') || $this->email_verified_at !== null;
    }

    public function isStudent(): bool
    {
        return $this->hasRole('student');
    }

    public function isLecturer(): bool
    {
        return $this->hasRole('lecturer');
    }

    public function isApprover(): bool
    {
        return $this->hasAnyRole(['lecturer', 'program_coordinator', 'kaprodi', 'kajur']);
    }

    public function isStaff(): bool
    {
        return $this->hasAnyRole(['program_coordinator', 'kaprodi', 'kajur']);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'team_members')->using(UuidPivot::class)
            ->withPivot(['role', 'joined_at'])
            ->withTimestamps();
    }

    public function coordinatedBlocks(): HasMany
    {
        return $this->hasMany(PblBlock::class, 'coordinator_id');
    }

    public function mentoredProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'mentor_id');
    }

    public function activeTeam(): ?Team
    {
        return $this->teams()->whereIn('teams.status', [TeamStatus::Forming, TeamStatus::Active])->latest('team_members.joined_at')->first();
    }

    public function gitIdentities(): HasMany
    {
        return $this->hasMany(GitIdentity::class);
    }

    public function logbooks(): HasMany
    {
        return $this->hasMany(Logbook::class);
    }

    public function peerAssessmentsGiven(): HasMany
    {
        return $this->hasMany(PeerAssessment::class, 'evaluator_id');
    }

    public function peerAssessmentsReceived(): HasMany
    {
        return $this->hasMany(PeerAssessment::class, 'evaluatee_id');
    }

    public function selfAssessments(): HasMany
    {
        return $this->hasMany(SelfAssessment::class);
    }

    public function reflections(): HasMany
    {
        return $this->hasMany(Reflection::class);
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(Contribution::class);
    }
}
