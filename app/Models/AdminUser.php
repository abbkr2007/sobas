<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class AdminUser extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, HasRoles, Notifiable;

    public const FULL_ADMIN_TYPE = 'admin';
    public const STAFF_ADMIN_TYPE = 'staff_admin';
    public const DEMO_ADMIN_TYPE = 'demo_admin';

    public const ACCOUNT_TYPES = [self::FULL_ADMIN_TYPE, self::STAFF_ADMIN_TYPE, self::DEMO_ADMIN_TYPE];

    public const ADMIN_MENUS = [
        'admin.users' => 'Users',
        'admin.applicants' => 'Applicant',
        'admin.admissions' => 'Admission',
        'admin.confirmations' => 'Confirmation List',
        'admin.student-id-cards' => 'Student ID Cards',
        'admin.payments' => 'Payment History',
        'admin.settings' => 'Application Control',
    ];

    protected $guard_name = 'web';

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'email_verified_at',
        'phone_number',
        'password',
        'user_type',
        'login_name',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['email_verified_at' => 'datetime'];

    public function isFullAdmin(): bool
    {
        return $this->user_type === self::FULL_ADMIN_TYPE;
    }

    public function isAdmin(): bool
    {
        return true;
    }

    public function adminMenus(): array
    {
        if ($this->isFullAdmin()) {
            return self::ADMIN_MENUS;
        }

        if ($this->user_type !== self::STAFF_ADMIN_TYPE) {
            return [];
        }

        $permissions = $this->getDirectPermissions()->where('guard_name', 'web')->pluck('name')->all();

        return array_intersect_key(self::ADMIN_MENUS, array_flip($permissions));
    }

    public function canAccessAdminMenu(string $menu): bool
    {
        return isset($this->adminMenus()[$menu]);
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }
}
