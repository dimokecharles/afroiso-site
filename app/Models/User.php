<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'is_active'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Concerns\Audited, HasFactory, Notifiable;

    /** A new login is an active administrator unless it is given something else. */
    protected $attributes = ['role' => 'admin', 'is_active' => true];

    /** What each role is called. */
    public const ROLES = ['admin' => 'Administrator', 'finance' => 'Finance', 'sales' => 'Sales', 'content' => 'Content editor', 'facilitator' => 'Facilitator'];

    /**
     * The parts of the admin panel each role can open. Administrators can open everything, including staff logins.
     * Areas: dashboard, contacts, enquiries, enrolments, payments, consulting, applications, marking, content, staff.
     */
    public const AREAS = [
        'finance' => ['dashboard', 'contacts', 'enrolments', 'payments', 'consulting'],
        'sales' => ['dashboard', 'contacts', 'enquiries', 'enrolments', 'consulting', 'applications'],
        'content' => ['content'],
        'facilitator' => ['marking'],
    ];

    /** Whether this person has finished setting up two-step login with an authenticator app. */
    public function hasTwoFactor(): bool
    {
        return $this->two_factor_confirmed_at !== null && $this->two_factor_secret !== null;
    }

    /** Administrators and Finance must use two-step login. The roles are listed in config/afroiso.php. */
    public function requiresTwoFactor(): bool
    {
        return in_array($this->role ?: 'admin', config('afroiso.two_factor_roles', []), true);
    }

    /** True when this person must set up two-step login before they can use anything else in the panel. */
    public function needsTwoFactorSetup(): bool
    {
        return config('afroiso.require_two_factor') && $this->requiresTwoFactor() && ! $this->hasTwoFactor();
    }

    public function canAccess(string $area): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $role = $this->role ?: 'admin';

        return $role === 'admin' || in_array($area, self::AREAS[$role] ?? [], true);
    }

    /** The courses a facilitator marks. */
    public function facilitatedCourses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_facilitator');
    }

    public function facilitatedCourseIds(): array
    {
        return $this->facilitatedCourses()->pluck('courses.id')->map(fn ($id) => (int) $id)->all();
    }

    /** Administrators mark for every course; facilitators only for the courses they are linked to. */
    public function seesAllCourses(): bool
    {
        return ($this->role ?: 'admin') === 'admin';
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role ?: 'admin'] ?? ucfirst((string) $this->role);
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
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'must_change_password' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
