<?php

// Updated app/Models/User.php (Fixed permission bypass for admin roles)

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    /**
     * Relation: User belongs to a Role.
     */
    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Check if user has a specific permission and action.
     *
     * @param string $permissionName  Permission name (e.g., 'attributes', 'products')
     * @param string $action          Action (e.g., 'can_create', 'can_view', 'can_update', 'can_delete')
     * @return bool
     */
    public function hasPermission(string $permissionName, string $action = 'can_view'): bool
    {
        // Ensure role exists first
        if (!$this->role) {
            return false;
        }

        // Only Super-Admin bypass - they have all permissions
        $roleName = strtolower($this->role->name);
        if ($roleName === 'super-admin') {
            return true;
        }

        // Find permission with pivot data
        $permission = $this->role->permissions()
            ->where('name', $permissionName)
            ->first();

        if (!$permission) {
            return false;
        }

        // Check if pivot field exists and is true
        return (bool) ($permission->pivot->{$action} ?? false);
    }

    /**
     * Convenient wrappers (optional)
     */
    public function canView($permission)
    {
        return $this->hasPermission($permission, 'can_view');
    }

    public function canCreate($permission)
    {
        return $this->hasPermission($permission, 'can_create');
    }

    public function canUpdate($permission)
    {
        return $this->hasPermission($permission, 'can_update');
    }

    public function canDelete($permission)
    {
        return $this->hasPermission($permission, 'can_delete');
    }
}
