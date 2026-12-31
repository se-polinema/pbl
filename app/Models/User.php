<?php

namespace App\Models;

use App\Enums\TeamStatus;
use App\Enums\AuthProvider;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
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

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes, HasRoles, LogsActivity;

    protected $fillable = [
        'name', 'email', 'password',
        'nim', 'nip', 'google_id',
        'avatar', 'phone', 'auth_provider',
        'study_program_id', 'department_id',
    ];

    protected $hidden = ['password', 'remember_token'];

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
        return LogOptions::defaults()->logFillable();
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
        return $this->belongsToMany(Team::class, 'team_members')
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
