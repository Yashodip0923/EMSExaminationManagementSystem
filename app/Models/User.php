<?php

namespace App\Models;

use App\Traits\BroadcastsSystemUpdates;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

use Spatie\Permission\Traits\HasRoles;
use App\Traits\LogsActivity;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasUlids, SoftDeletes, HasRoles, LogsActivity;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'student_id', 'abc_id', 'adhar_card_id', 'prn',
        'first_name', 'last_name', 'middle_name', 'mother_name',
        'mother_name_in_marathi', 'full_name_in_marathi',
        'email', 'mobile1', 'mobile2', 'password',
        'date_of_birth', 'gender', 'photo_path', 'signature_path',
        'is_active', 'default_role_id', 'localized_permissions',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'mobile1_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_mobile1_verified' => 'boolean',
            'localized_permissions' => 'array',
        ];
    }
    
    // Relationships mapping
    public function defaultRole()
    {
        return $this->belongsTo(Role::class, 'default_role_id');
    }
    
    public function roles()
    {
        return $this->morphToMany(Role::class, 'model', 'user_has_roles', 'model_id', 'role_id')
                    ->using(UserHasRole::class);
    }
    
    public function directPermissions()
    {
        return $this->morphToMany(Permission::class, 'model', 'user_role_has_permissions', 'model_id', 'permission_id')
                    ->using(UserRoleHasPermission::class);
    }

    public function documents()
    {
        return $this->hasMany(UserDocument::class);
    }

    public function departmentStaff()
    {
        return $this->hasMany(DepartmentTeacher::class, 'teacher_id');
    }

    public function hodRoles()
    {
        return $this->hasMany(DepartmentHod::class, 'hod_id');
    }

    public function getFullNameAttribute()
    {
        return "{$this->first_name} {$this->middle_name} {$this->last_name}";
    }

    public function hasRole($role)
    {
        if (is_string($role)) {
            return $this->roles->contains('name', $role);
        }
        if (is_array($role)) {
            return $this->roles->whereIn('name', $role)->count() > 0;
        }
        return false;
    }

    public function isAdmin()
    {
        return $this->hasRole('Admin');
    }

    /**
     * Detects if a new role overlaps with current roles in terms of permissions.
     */
    public function getOverlappingPermissions($newRoleId)
    {
        $newRole = Role::with('permissions')->find($newRoleId);
        if (!$newRole) return collect();

        $currentPermissionIds = $this->roles()
            ->with('permissions')
            ->get()
            ->pluck('permissions.*.id')
            ->flatten()
            ->unique();

        $newPermissionIds = $newRole->permissions->pluck('id');

        return Permission::whereIn('id', $currentPermissionIds->intersect($newPermissionIds))->get();
    }

    public function hasPermissionTo($permission)
    {
        // Handle array of permissions (OR logic)
        if (is_array($permission)) {
            foreach ($permission as $perm) {
                if ($this->hasPermissionTo($perm)) return true;
            }
            return false;
        }

        // 1. Super-Admin Check
        if ($this->hasRole('Admin')) return true;

        // 2. Direct Global Permissions
        if ($this->directPermissions->contains('name', $permission)) return true;

        $overrides = $this->localized_permissions ?? [];
        
        // 3. Contextual Check: Always use the 'active_role' logic
        $activeRole = $this->active_role;
        if ($activeRole) {
            if (isset($overrides[$activeRole->id])) {
                if (is_array($overrides[$activeRole->id])) {
                    return in_array($permission, $overrides[$activeRole->id]);
                }
                if ($overrides[$activeRole->id] === true) {
                    return $activeRole->permissions->contains('name', $permission);
                }
            }
            return $activeRole->permissions->contains('name', $permission);
        }

        return false;
    }

    public function getActiveRoleAttribute()
    {
        $activeRoleId = session('active_role_id') ?? $this->default_role_id;
        
        if ($activeRoleId) {
            $role = $this->roles()->with('permissions')->find($activeRoleId);
            if ($role) return $role;
        }
        
        return $this->roles->first();
    }
}
