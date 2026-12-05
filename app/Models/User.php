<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * Areas of the admin panel a user can be given access to.
     */
    public const MODULES = [
        'products' => 'Products, brands & categories',
        'purchases' => 'Buying & suppliers',
        'stock' => 'Stock & adjustments',
        'orders' => 'Online orders',
        'wholesale' => 'Wholesale customers & invoices',
        'pos' => 'Shop billing (POS)',
        'expenses' => 'Expenses',
        'reports' => 'Reports & profit',
        'users' => 'Staff logins',
        'settings' => 'Business settings',
    ];

    /**
     * Roles and the areas each one opens by default. Super Admin always sees everything.
     * Per-user ticks on the staff form override these defaults.
     */
    public const ROLE_DEFAULTS = [
        'Super Admin' => ['*'],
        'Manager' => ['products', 'purchases', 'stock', 'orders', 'wholesale', 'pos', 'expenses', 'reports'],
        'Cashier' => ['pos'],
        'Stock Keeper' => ['products', 'purchases', 'stock'],
        'Order Handler' => ['orders'],
        'Accountant' => ['expenses', 'reports', 'wholesale'],
        'Staff' => [],
    ];

    public const TYPES = ['Super Admin', 'Manager', 'Cashier', 'Stock Keeper', 'Order Handler', 'Accountant', 'Staff'];

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'type',
        'permissions',
        'is_active',
        'image_path',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'permissions' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->type === 'Super Admin';
    }

    /** Modules this user can open. */
    public function modules(): array
    {
        if ($this->isSuperAdmin()) {
            return array_keys(self::MODULES);
        }

        return $this->permissions ?? (self::ROLE_DEFAULTS[$this->type] ?? []);
    }

    public function canAccess(string $module): bool
    {
        return $this->isSuperAdmin() || in_array($module, $this->modules(), true);
    }
}
