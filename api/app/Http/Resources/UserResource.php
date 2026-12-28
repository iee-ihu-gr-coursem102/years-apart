<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The signed-in player. Allow-list: never add password, remember_token, is_admin or github_id.
 *
 * @mixin User
 */
final class UserResource extends JsonResource
{
    /**
     * @return array{id: int, nickname: string, email: string, has_password: bool}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nickname' => $this->nickname,
            'email' => $this->email,
            'has_password' => $this->hasPassword(),
        ];
    }
}
