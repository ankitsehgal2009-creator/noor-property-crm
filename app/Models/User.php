<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use BelongsToTenant, Notifiable;

    public const ROLES = ['super_admin', 'owner', 'staff', 'telecaller', 'partner'];

    protected $fillable = ['tenant_id', 'name', 'email', 'phone', 'password', 'role', 'commission_pct', 'company', 'area', 'locale', 'theme', 'accent', 'nav_style', 'active'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'active' => 'boolean', 'last_login_at' => 'datetime'];
    }

    public function isSuperAdmin(): bool { return $this->role === 'super_admin'; }
    public function isOwner(): bool { return in_array($this->role, ['owner', 'super_admin'], true); }
    public function isPartner(): bool { return $this->role === 'partner'; }
    public function canCapture(): bool { return in_array($this->role, ['super_admin', 'owner', 'staff'], true); }
    public function isStaff(): bool { return in_array($this->role, ['staff', 'telecaller'], true); }

    /** Owner and super admin see everything; staff see their own; partners see theirs. */
    public function canSeeAllLeads(): bool { return $this->isOwner(); }

    public function canSeeOwnerContacts(): bool
    {
        return $this->isOwner() || ($this->role === 'staff' && (bool) Setting::get('staff_see_owner_phone', false));
    }

    public function assignedLeads() { return $this->hasMany(Lead::class, 'assigned_to'); }
    public function partnerLeads() { return $this->hasMany(Lead::class, 'partner_id'); }
    public function tasks() { return $this->hasMany(Task::class, 'assigned_to'); }
}
