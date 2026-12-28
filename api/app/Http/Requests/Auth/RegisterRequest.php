<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\DTOs\Users\NewUserData;
use App\Services\Users\UserAccountService;
use Closure;
use Illuminate\Validation\Rules\Password;

final class RegisterRequest extends GuestRequest
{
    /**
     * @return array<string, list<string|Closure|Password>>
     */
    public function rules(): array
    {
        return [
            'nickname' => ['bail', 'required', 'string', 'min:2', 'max:100'],
            'email' => ['bail', 'required', 'string', 'email', 'max:255', $this->emailNotTaken(...)],
            'password' => ['bail', 'required', 'string', 'confirmed', 'max:255', Password::min(8)],
        ];
    }

    /**
     * New accounts are never administrators, whatever the request contains.
     */
    public function newUserData(): NewUserData
    {
        return new NewUserData(
            nickname: $this->validated('nickname'),
            email: $this->validated('email'),
            password: $this->validated('password'),
            isAdmin: false,
        );
    }

    /**
     * Uniqueness is checked through the service layer, not with a database validation rule.
     *
     * @param  Closure(string): mixed  $fail
     */
    private function emailNotTaken(string $attribute, mixed $value, Closure $fail): void
    {
        if (app(UserAccountService::class)->isEmailTaken($value)) {
            $fail(__('validation.unique', ['attribute' => $attribute]));
        }
    }
}
