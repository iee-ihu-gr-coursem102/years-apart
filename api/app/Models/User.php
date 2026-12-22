<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * `is_admin` is intentionally NOT fillable: it is only ever set through forceFill().
 */
#[Fillable(['nickname', 'email', 'password', 'github_id'])]
#[Hidden(['password', 'remember_token', 'is_admin', 'github_id'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }

    /**
     * Completed games played by this user.
     *
     * @return HasMany<Game, $this>
     */
    public function games(): HasMany
    {
        return $this->hasMany(Game::class);
    }

    /**
     * Whether the user has a local password (false for passwordless GitHub accounts).
     */
    public function hasPassword(): bool
    {
        return $this->password !== null;
    }

    /**
     * Whether the user may open the hidden admin panel.
     * Wired into Filament's FilamentUser::canAccessPanel() once Filament is installed.
     */
    public function canAccessAdmin(): bool
    {
        return (bool) $this->is_admin;
    }
}
