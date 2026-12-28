<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use Illuminate\Validation\Rules\Password;

/**
 * Rules shared by registration and the profile, so both accept the same nicknames and passwords.
 */
trait HasAccountRules
{
    /**
     * @return list<string>
     */
    protected function nicknameRules(): array
    {
        return ['bail', 'required', 'string', 'min:2', 'max:100'];
    }

    /**
     * @return list<string|Password>
     */
    protected function newPasswordRules(): array
    {
        return ['bail', 'required', 'string', 'confirmed', 'max:255', Password::min(8)];
    }

    /**
     * The password the signed-in user has now.
     *
     * @return list<string>
     */
    protected function currentPasswordRules(): array
    {
        return ['bail', 'required', 'string', 'current_password:web'];
    }
}
