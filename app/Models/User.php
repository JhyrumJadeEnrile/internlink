<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'department', 'section', 'company_name', 'program_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function placement(): HasOne
    {
        return $this->hasOne(Placement::class, 'student_id');
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function programs(): BelongsToMany
    {
        return $this->belongsToMany(Program::class, 'coordinator_program', 'coordinator_id', 'program_id');
    }

    public function coordinatorClasses(): HasMany
    {
        return $this->hasMany(CoordinatorClass::class, 'coordinator_id');
    }

    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(CoordinatorClass::class, 'class_user', 'user_id', 'class_id');
    }

    public function supervisedPlacements(): HasMany
    {
        return $this->hasMany(Placement::class, 'supervisor_id');
    }

    public function coordinatedPlacements(): HasMany
    {
        return $this->hasMany(Placement::class, 'coordinator_id');
    }

    public function timeLogs(): HasMany
    {
        return $this->hasMany(TimeLog::class, 'student_id');
    }

    public function internshipDocuments(): HasMany
    {
        return $this->hasMany(InternshipDocument::class, 'student_id');
    }

    public function weeklyJournals(): HasMany
    {
        return $this->hasMany(WeeklyJournal::class, 'student_id');
    }

    public function scheduleNotes(): HasMany
    {
        return $this->hasMany(ScheduleNote::class, 'student_id');
    }

    public function gmailConnection(): HasOne
    {
        return $this->hasOne(GmailConnection::class);
    }

    public function messageContacts(): Collection
    {
        if ($this->role === 'admin') {
            return self::query()->where('id', '!=', $this->id)->orderBy('name')->get();
        }

        $placements = Placement::query();

        match ($this->role) {
            'student' => $placements->where('student_id', $this->id),
            'coordinator' => $placements->where('coordinator_id', $this->id),
            'supervisor' => $placements->where('supervisor_id', $this->id),
            default => $placements->whereRaw('1 = 0'),
        };

        $classContactIds = match ($this->role) {
            'student' => $this->classes()
                ->with('students')
                ->get()
                ->flatMap(fn (CoordinatorClass $class) => [
                    $class->coordinator_id,
                    ...$class->students->modelKeys(),
                ]),
            'coordinator' => $this->coordinatorClasses()
                ->with('students')
                ->get()
                ->flatMap(fn (CoordinatorClass $class) => $class->students->modelKeys()),
            default => collect(),
        };

        $ids = $placements->get()
            ->flatMap(fn (Placement $placement) => [
                $placement->student_id,
                $placement->coordinator_id,
                $placement->supervisor_id,
            ])
            ->merge($classContactIds)
            ->unique()
            ->reject(fn (int $id) => $id === $this->id);

        return self::query()->whereIn('id', $ids)->orderBy('name')->get();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
