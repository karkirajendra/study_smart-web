<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\StudySmart\Mail\EmailTemplates;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\URL;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * StudySmart account (students, content managers and administrators).
 */
class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_STUDENT = 'student';

    public const ROLE_CONTENT_MANAGER = 'content_manager';

    public const ROLE_ADMIN = 'admin';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'timezone',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_last_step' => 'integer',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * Whether this account's role holds a permission. Roles and permissions live in ss_roles / ss_permissions.
     */
    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->permissionKeys(), true);
    }

    /** @return list<string> */
    public function permissionKeys(): array
    {
        return once(fn () => \Illuminate\Support\Facades\DB::table('ss_permission_role')
            ->join('ss_roles', 'ss_roles.id', '=', 'ss_permission_role.role_id')
            ->join('ss_permissions', 'ss_permissions.id', '=', 'ss_permission_role.permission_id')
            ->where('ss_roles.key', $this->role)
            ->pluck('ss_permissions.key')
            ->all());
    }

    /** Content managers and administrators can curate the StudySmart catalogue (spec §2.3). */
    public function canManageStudySmartContent(): bool
    {
        return $this->hasPermission('studysmart.content.manage');
    }

    public function profile(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(\App\Models\StudySmart\StudentProfile::class, 'user_id');
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null && $this->two_factor_secret !== null;
    }

    public function hasVerifiedEmail(): bool
    {
        return $this->email_verified_at !== null;
    }

    /** Sent by the StudySmart register flow (spec FR-01 onboarding). */
    public function sendEmailVerificationNotification(): void
    {
        $url = URL::temporarySignedRoute('studysmart.verify', now()->addHours(48), [
            'user' => $this->id,
            'hash' => sha1((string) $this->email),
        ]);

        EmailTemplates::send('auth.verify_email', (string) $this->email, ['name' => $this->name, 'url' => $url]);
    }

    /** Called by Laravel's password broker. */
    public function sendPasswordResetNotification($token): void
    {
        $url = route('studysmart.password.reset', ['token' => $token, 'email' => $this->email]);

        EmailTemplates::send('auth.password_reset', (string) $this->email, ['name' => $this->name, 'url' => $url]);
    }
}
