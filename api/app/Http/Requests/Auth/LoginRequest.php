<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

final class LoginRequest extends GuestRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['bail', 'required', 'string', 'email'],
            'password' => ['bail', 'required', 'string'],
        ];
    }
}
