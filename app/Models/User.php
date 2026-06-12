<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Models\SystemNotification;
use Illuminate\Support\Collection;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Mass assignable fields
     */
    protected $fillable = [

        'name',
        'email',
        'password',

        'role_id',

        'department_id',
        'department_unit_id',

        'government_grade',
        'erp_level',
        'designation',
        'signature_type',
        'signature_data',
        'is_approved',
        'approved_at',
        'approved_by',
        'panels_customized',

    ];

    /**
     * Hidden fields
     */
    protected $hidden = [

        'password',
        'remember_token',
        'signature_data',

    ];

    /**
     * Casts
     */
    protected $casts = [

        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_approved' => 'boolean',
        'approved_at' => 'datetime',
        'panels_customized' => 'boolean',

    ];

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            $user->signature_type ??= 'system';
            $user->signature_data ??= static::dummySignatureData($user->name);
        });
    }

    public static function dummySignatureData(?string $name): string
    {
        $safeName = htmlspecialchars(
            trim((string) $name) !== '' ? trim((string) $name) : 'EWAMS User',
            ENT_QUOTES | ENT_XML1,
            'UTF-8'
        );
        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="480" height="140" viewBox="0 0 480 140">
  <rect width="480" height="140" fill="white" fill-opacity="0"/>
  <text x="20" y="86" fill="#172554" font-size="42" font-family="cursive" font-style="italic">{$safeName}</text>
  <path d="M18 104 C120 118, 260 92, 455 108" fill="none" stroke="#172554" stroke-width="3" stroke-linecap="round"/>
</svg>
SVG;

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * Role Relationship
     */
    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Department Relationship
     */
    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Department Unit Relationship
     */
    public function departmentUnit()
    {
        return $this->belongsTo(DepartmentUnit::class);
    }

      /**
 * System Notifications
 */
    public function systemNotifications()
    {
         return $this->hasMany(SystemNotification::class);
    }

    /**
    * Unread Notifications
    */
    public function unreadSystemNotifications()
    {
         return $this->systemNotifications()
            ->where('is_read', false);
    }

    public function actingAssignments()
    {
        return $this->hasMany(ActingAssignment::class, 'acting_user_id');
    }

    public function navigationPanels()
    {
        return $this->belongsToMany(
            NavigationPanel::class,
            'navigation_panel_user'
        );
    }

    public function purchaseRequisitions()
    {
        return $this->hasMany(
            PurchaseRequisition::class,
            'requesting_officer_id'
        );
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function canAccessPanel(string $slug): bool
    {
        if ($this->isSystemAdmin()) {
            return true;
        }

        if (! $this->is_approved) {
            return false;
        }

        if ($this->panels_customized) {
            return $this->navigationPanels()
                ->where('slug', $slug)
                ->where('is_active', true)
                ->exists();
        }

        $panel = NavigationPanel::with('group')
            ->where('slug', $slug)
            ->where('is_active', true)
            ->first();

        if (! $panel) {
            return false;
        }

        if (! $panel->group) {
            return $this->role?->navigationPanels()
                ->whereKey($panel->id)
                ->exists() ?? false;
        }

        if (! $panel->group->is_active) {
            return false;
        }

        return $panel->group->roles()
            ->whereKey($this->role_id)
            ->exists()
            || $panel->group->departments()
                ->whereKey($this->department_id)
                ->exists();
    }

    public function accessibleNavigationGroups(): Collection
    {
        if ($this->isSystemAdmin()) {
            return NavigationGroup::with([
                'panels' => fn ($query) => $query->where('is_active', true),
            ])
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get()
                ->filter(fn ($group) => $group->panels->isNotEmpty())
                ->values();
        }

        $panelIds = NavigationPanel::where('is_active', true)
            ->get()
            ->filter(fn ($panel) => $this->canAccessPanel($panel->slug))
            ->pluck('id');

        return NavigationGroup::with([
            'panels' => fn ($query) => $query
                ->where('is_active', true)
                ->whereIn('id', $panelIds),
        ])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->filter(fn ($group) => $group->panels->isNotEmpty())
            ->values();
    }

    public function effectiveRoleNames(): Collection
    {
        $roles = collect([$this->role?->name])->filter();

        $actingRoles = $this->actingAssignments()
            ->activeNow()
            ->pluck('role_name');

        $effectiveRoles = $roles->merge($actingRoles)->unique();

        if ($effectiveRoles->contains('Internal Auditor')) {
            $effectiveRoles->push('Audit');
        }

        return $effectiveRoles->unique()->values();
    }

    public function hasRole(string $roleName): bool
    {
        return $this->role?->name === $roleName;
    }

    public function hasEffectiveRole(string $roleName): bool
    {
        return $this->effectiveRoleNames()->contains($roleName);
    }

    public function isSystemAdmin(): bool
    {
        return $this->hasRole('System Admin');
    }
    /**
     * Determine if user has global access
     */
    public function hasGlobalAccess()
    {
        return $this->effectiveRoleNames()->intersect([
            'System Admin',
            'Council Secretary',
            'Director Finance',
            'Finance Officer',
            'Accounts Officer',
            'Chief Procurement Officer',
            'Procurement Officer',
            'Stores Officer',
            'Head of Stores',
            'Internal Auditor',
            'Assistant Auditor',
        ])->isNotEmpty();
    }

    /**
     * Determine if user is executive
     */
    public function isExecutive()
    {
        return $this->effectiveRoleNames()->intersect([
            'Council Secretary',
            'Director Finance',
            'HOD',
            'Chief Procurement Officer',
            'Head of Stores',
        ])->isNotEmpty();
    }

    /**
     * Determine if user is auditor
     */
    public function isAuditor()
    {
        return $this->effectiveRoleNames()->intersect(
            [
                'Internal Auditor',
                'Assistant Auditor',
            ]
        )->isNotEmpty();
    }

    /**
     * Determine if user is ICT
     */
    public function isICT()
    {
        return $this->effectiveRoleNames()->intersect(
            [
                'ICT Officer',
                'System Admin',
            ]
        )->isNotEmpty();
    }

    /**
     * Determine if user can pre-audit
     */
    public function canPreAudit()
    {
        return $this->isAuditor();
    }

    /**
     * Determine if user can manage procurement
     */
    public function canManageProcurement()
    {
        return $this->effectiveRoleNames()->intersect(
            [
                'Chief Procurement Officer',
                'Procurement Officer',
            ]
        )->isNotEmpty();
    }

    /**
     * Determine if user can delegate authority
     */
    public function canDelegateAuthority()
    {
        return $this->effectiveRoleNames()->intersect(
            [
                'Director Finance',
                'HOD',
                'Chief Procurement Officer',
                'Internal Auditor',
                'Head of Stores',
            ]
        )->isNotEmpty();
    }

    /**
     * Determine if user can assign tasks
     */
    public function canAssignTasks()
    {
        return $this->canDelegateAuthority()
            || $this->canPreAudit()
            || $this->canManageProcurement();
    }

    public function canDelegateApprovalTo(
        ApprovalAction $action,
        User $delegate
    ): bool {
        if (! $this->canAssignTasks() || $delegate->is($this)) {
            return false;
        }

        $delegateRoles = $this->processingDelegateRolesFor(
            $action->role_required
        );

        if (
            ! $this->canDelegateToAnyOfficerFor($action->role_required)
            && ! in_array($delegate->role?->name, $delegateRoles, true)
        ) {
            return false;
        }

        if ($this->requiresDepartmentUnitDelegation($action->role_required)) {
            return $this->sharesDepartmentUnitWith($delegate);
        }

        return true;
    }

    public function processingDelegateRolesFor(string $headRole): array
    {
        return match ($headRole) {
            'HOD' => ['Requesting Officer'],
            'Chief Procurement Officer' => ['Procurement Officer'],
            'Internal Auditor', 'Audit' => ['Assistant Auditor'],
            'Director Finance' => [
                'Finance Officer',
                'Accounts Officer',
            ],
            'Head of Stores' => ['Stores Officer'],
            default => [],
        };
    }

    public static function actingOfficerRolesFor(string $roleName): array
    {
        return match ($roleName) {
            'Director Finance' => ['Finance Officer'],
            default => [],
        };
    }

    public function canDelegateToAnyOfficerFor(string $headRole): bool
    {
        return ($this->department_unit_id || $this->department_id)
            && in_array($headRole, [
                'HOD',
                'Internal Auditor',
                'Audit',
            ], true);
    }

    public function canDelegateProcessingFor(string $headRole): bool
    {
        return $this->canDelegateToAnyOfficerFor($headRole)
            || $this->processingDelegateRolesFor($headRole) !== [];
    }

    public function requiresDepartmentUnitDelegation(string $headRole): bool
    {
        return in_array($headRole, [
            'HOD',
            'Internal Auditor',
            'Audit',
            'Chief Procurement Officer',
        ], true);
    }

    public function sharesDepartmentUnitWith(User $delegate): bool
    {
        if ($this->department_unit_id) {
            return (int) $delegate->department_unit_id
                === (int) $this->department_unit_id;
        }

        if ($this->department_id) {
            return (int) $delegate->department_id
                === (int) $this->department_id;
        }

        return true;
    }

    /**
     * Determine if user can access department transactions
     */
    public function canViewDepartmentTransactions()
    {
        if ($this->hasGlobalAccess()) {
            return true;
        }

        return $this->effectiveRoleNames()->intersect([
            'HOD',
        ])->isNotEmpty();
    }

    /**
     * Determine if user can only access own transactions
     */
    public function ownTransactionsOnly()
    {
        return ! $this->canViewDepartmentTransactions()
            && ! $this->hasGlobalAccess();
    }

    /**
     * Determine if user can view all transactions
     */
    public function canViewAllTransactions()
    {
        return $this->hasGlobalAccess();
    }

    /**
     * Placeholder for delegated authority
     */
    public function hasDelegatedAuthority()
    {
        return ApprovalAction::where('assigned_to', $this->id)
            ->where('status', 'Pending')
            ->exists();
    }

    /**
     * Get role name
     */
    public function roleName()
    {
        return $this->role?->name;
    }

    /**
     * Get department scope
     */
    public function departmentScope()
    {
        return $this->department_id;
    }
}
