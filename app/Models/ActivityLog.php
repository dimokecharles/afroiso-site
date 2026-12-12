<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use LogicException;

/**
 * One line in the permanent record of what staff did in the admin panel: who, what, the old and new
 * values, when, and from which IP address. The panel only reads and exports it. Nothing in the
 * application edits or deletes a line, and the model refuses to, whoever is signed in.
 */
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    /** The name of the admin section each kind of record belongs to. */
    public const SECTIONS = [
        Order::class => 'Payments',
        Coupon::class => 'Coupons',
        TeamPackage::class => 'Team packages',
        Course::class => 'Courses',
        Intake::class => 'Courses',
        Publication::class => 'Publications',
        Post::class => 'Blog',
        Testimonial::class => 'Testimonials',
        Certificate::class => 'Certificates',
        Application::class => 'Student applications',
        Submission::class => 'Marking',
        Announcement::class => 'Announcements',
        Contact::class => 'Contacts',
        Enquiry::class => 'Enquiries and leads',
        Project::class => 'Consulting projects',
        User::class => 'Staff logins',
    ];

    /** Values that are never written to the log; a change to one is shown as "[hidden]". */
    private const SECRET = ['password', 'remember_token', 'token', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_last_step'];

    /** Bookkeeping columns that do not count as a change a person made. */
    private const IGNORED = ['created_at', 'updated_at', 'last_login_at', 'two_factor_last_step', 'remember_token'];

    protected $fillable = ['user_id', 'user_name', 'user_role', 'section', 'action', 'subject_type', 'subject_id', 'subject_label', 'old_values', 'new_values', 'ip_address'];

    protected $casts = ['old_values' => 'array', 'new_values' => 'array', 'created_at' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('The activity log cannot be changed.'));
        static::deleting(fn () => throw new LogicException('The activity log cannot be deleted from.'));
    }

    /** Record a create, edit or delete of a model by the staff member who is signed in. Nothing is recorded for other visitors. */
    public static function recordChange(Model $model, string $action): void
    {
        $old = $new = null;

        if ($action === 'created') {
            $new = self::clean($model->getAttributes());
        } elseif ($action === 'deleted') {
            $old = self::clean($model->getAttributes());
        } else {
            $changed = array_diff_key($model->getChanges(), array_flip(self::IGNORED));
            if ($changed === []) {
                return;
            }
            $new = self::clean($changed);
            $old = self::clean(array_intersect_key($model->getOriginal(), $changed));
        }

        self::write(
            section: self::SECTIONS[$model::class] ?? class_basename($model),
            action: $action,
            subject: $model,
            old: $old,
            new: $new,
        );
    }

    /** Record something that is not a model change, such as an edit to the website text. */
    public static function note(string $section, string $action, string $label, ?array $old = null, ?array $new = null): void
    {
        self::write($section, $action, null, $old, $new, $label);
    }

    private static function write(string $section, string $action, ?Model $subject, ?array $old, ?array $new, ?string $label = null): void
    {
        $user = Auth::guard('web')->user();
        if ($user === null) {
            return;
        }

        static::create([
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_role' => $user->role ?: 'admin',
            'section' => $section,
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'subject_label' => $label ?? ($subject ? self::labelFor($subject) : null),
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => Request::ip(),
        ]);
    }

    private static function labelFor(Model $model): string
    {
        // Raw attributes only: a model can have a method called "reference" that is not a column.
        $attributes = $model->getAttributes();
        foreach (['reference', 'title', 'name', 'code', 'customer_name', 'email', 'number', 'subject'] as $field) {
            $value = $attributes[$field] ?? null;
            if (is_string($value) && $value !== '') {
                return mb_substr($value, 0, 200);
            }
        }

        return '#'.$model->getKey();
    }

    /** Hide secrets and shorten very long text so one line stays readable. */
    private static function clean(array $values): array
    {
        $clean = [];
        foreach ($values as $key => $value) {
            if (in_array($key, self::IGNORED, true)) {
                continue;
            }
            if (in_array($key, self::SECRET, true)) {
                $clean[$key] = '[hidden]';
            } elseif (is_string($value) && mb_strlen($value) > 2000) {
                $clean[$key] = mb_substr($value, 0, 2000).'…';
            } else {
                $clean[$key] = is_scalar($value) || $value === null ? $value : json_encode($value);
            }
        }

        return $clean;
    }
}
