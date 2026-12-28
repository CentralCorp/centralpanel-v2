<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PanelAdminRole extends Model
{
    use HasFactory;

    protected $table = 'panel_admin_roles';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'color',
        'is_system',
        'permissions',
    ];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'permissions' => 'array',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'panel_role_id');
    }

    public function isAdminRole(): bool
    {
        if ($this->slug === 'admin') {
            return true;
        }

        return in_array('*', $this->permissions ?? [], true);
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isAdminRole()) {
            return true;
        }

        return in_array($permission, $this->permissions ?? [], true);
    }
}
