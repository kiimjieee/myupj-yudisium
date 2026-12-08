<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name','username','email','password','role','program_id','unit_id','must_change_password','is_active'];
    protected $hidden = ['password','remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function student() { return $this->hasOne(Student::class); }
    public function program() { return $this->belongsTo(Program::class); }
    public function unit() { return $this->belongsTo(Unit::class); }
    public function advisedStudents() { return $this->hasMany(Student::class, 'advisor_user_id'); }
    public function candidateBatches() { return $this->hasMany(YudisiumCandidateBatch::class, 'created_by'); }
    public function notifications() { return $this->hasMany(YudisiumNotification::class, 'user_id')->latest('sent_at'); }
    public function finalChecks() { return $this->hasMany(FinalCheck::class, 'checker_id'); }
    public function verificationResults() { return $this->hasMany(VerificationResult::class, 'verifier_id'); }
    public function roleAssignments(): HasMany { return $this->hasMany(UserRole::class); }

    /** Return the role selected for this authenticated session, or the account's default role. */
    public function currentRole(): string
    {
        $rawRole = (string) ($this->attributes['role'] ?? '');
        try {
            if (auth()->check() && (int) auth()->id() === (int) ($this->attributes['id'] ?? 0)) {
                $selected = session('active_role');
                if (is_string($selected) && $selected !== '' && $this->roleAssignments()->where('role', $selected)->exists()) {
                    return $selected;
                }
            }
        } catch (\Throwable $e) {
            // During migrations, seeders and console tasks there is no selected web role.
        }
        return $rawRole;
    }

    public function roleAssignmentFor(?string $role = null): ?UserRole
    {
        $role ??= $this->currentRole();
        if ($role === '') return null;
        return $this->roleAssignments()->where('role', $role)->with(['program', 'unit'])->first();
    }

    public function assignedRoleNames(): array
    {
        $roles = $this->roleAssignments()->pluck('role')->filter()->unique()->values()->all();
        return $roles ?: array_values(array_filter([(string) ($this->attributes['role'] ?? '')]));
    }

    public function getRoleAttribute($value): string
    {
        return $this->currentRole();
    }

    public function getProgramIdAttribute($value): ?int
    {
        $assignment = $this->activeRoleAssignment();
        return $assignment ? ($assignment->program_id === null ? null : (int) $assignment->program_id) : ($value === null ? null : (int) $value);
    }

    public function getUnitIdAttribute($value): ?int
    {
        $assignment = $this->activeRoleAssignment();
        return $assignment ? ($assignment->unit_id === null ? null : (int) $assignment->unit_id) : ($value === null ? null : (int) $value);
    }

    private function activeRoleAssignment(): ?UserRole
    {
        if (!$this->exists) return null;
        try {
            if (auth()->check() && (int) auth()->id() === (int) ($this->attributes['id'] ?? 0)) {
                $selected = session('active_role');
                if (is_string($selected) && $selected !== '') {
                    return $this->roleAssignments()->where('role', $selected)->first();
                }
            }
        } catch (\Throwable $e) {
            // No session in console contexts.
        }
        return null;
    }

    public function isAdmin(): bool { return $this->role === 'admin'; }
}
