<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

/**
 * Cuenta del panel. La cuenta fija (is_owner) es única, tiene acceso total
 * y no se puede eliminar, desactivar ni quitarle el rol Administrador.
 */
#[Fillable(['name', 'email', 'password', 'active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, MustVerifyEmailTrait, Notifiable;

    protected string $guard_name = 'web';

    /**
     * Valores por defecto, iguales a los de la tabla.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_owner' => false,
        'active' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_owner' => 'boolean',
            'active' => 'boolean',
        ];
    }

    public function isOwner(): bool
    {
        return (bool) $this->is_owner;
    }

    public function isAdministrator(): bool
    {
        return $this->isOwner() || $this->hasRole(Role::ADMIN);
    }

    /**
     * Puede entrar al panel: cuenta activa con algún rol (o la cuenta fija).
     */
    public function canAccessPanel(): bool
    {
        return $this->active && ($this->isOwner() || $this->roles->isNotEmpty());
    }

    public function roleLabel(): string
    {
        return $this->roles->pluck('name')->first() ?? ($this->isOwner() ? Role::ADMIN : 'Sin rol');
    }
}
