<?php

declare(strict_types=1);

namespace App\Http\Requests\Profile;

use App\Http\Requests\Concerns\HasAccountRules;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

final class UpdatePasswordRequest extends FormRequest
{
    use HasAccountRules;

    /**
     * Checked before the fields, so a GitHub-only account always gets 403 and never a validation error.
     */
    public function authorize(): Response
    {
        return $this->user()->hasPassword()
            ? Response::allow()
            : Response::deny('Password management is not available for accounts that sign in with GitHub only.');
    }

    /**
     * @return array<string, list<string|Password>>
     */
    public function rules(): array
    {
        return [
            'current_password' => $this->currentPasswordRules(),
            'password' => $this->newPasswordRules(),
        ];
    }
}
