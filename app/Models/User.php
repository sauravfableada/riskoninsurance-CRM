<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'type',
        'password',
        'phone',
        'country_code',
        'whatsapp',
        'whatsapp_country_code',
        'address',
        'job_title',
        'designation',
        'company',
        'city',
        'country',
        'avatar_path',
        'is_active',
        'role',
        'created_by',
        'modified_by',
        'updated_by',
        'deleted_by',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_active' => 'boolean',
    ];

    protected $appends = [
        'avatar_url',
    ];

    public function isMainAdmin(): bool
    {
        return $this->isAdmin();
    }

    public function isAdmin(): bool
    {
        return $this->hasAdminRole();
    }

    public function canReceiveLeadAssignmentPush(): bool
    {
        return ($this->type === 'staff' || ($this->type === null && $this->hasRole('staff')))
            && !$this->isAdmin();
    }

    public function hasMatrixPermission(string $permission): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($this->permissions()->where('name', $permission)->exists()) {
            return true;
        }

        try {
            if (Schema::hasTable('staff_permission_grants')) {
                $hasGrant = StaffPermissionGrant::query()
                    ->where('user_id', $this->id)
                    ->where('permission', $permission)
                    ->where('is_active', true)
                    ->whereNull('revoked_at')
                    ->exists();

                if ($hasGrant) {
                    return true;
                }
            }
        } catch (\Throwable $e) {
            // Fall through to matrix service if table is unavailable.
        }

        try {
            $service = app(\App\Services\TeamMemberService::class);
            $permissions = $service->getFlatPermissions($this->id);
            return in_array($permission, $permissions, true);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function accessRequests()
    {
        return $this->hasMany(StaffAccessRequest::class, 'user_id');
    }

    public function permissionGrants()
    {
        return $this->hasMany(StaffPermissionGrant::class, 'user_id');
    }

    public function assignedDeals()
    {
        return $this->hasMany(Deal::class, 'assigned_user_id');
    }

    protected function hasAdminRole(): bool
    {
        return $this->roles()->whereIn('name', ['admin', 'super-admin'])->exists();
    }

    public function getAvatarUrlAttribute(): string
    {
        $default = 'https://ui-avatars.com/api/?name=' . urlencode((string) $this->name) . '&background=F59E0B&color=ffffff&size=128';

        if (empty($this->avatar_path)) {
            return $default;
        }

        $path = ltrim((string) $this->avatar_path, '/');

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        if (Str::startsWith($path, 'storage/')) {
            $publicPath = public_path($path);
            return file_exists($publicPath) ? asset($path) : $default;
        }

        if (Storage::disk('public')->exists($path)) {
            return asset('storage/' . $path);
        }

        $publicPath = public_path($path);
        return file_exists($publicPath) ? asset($path) : $default;
    }
}
