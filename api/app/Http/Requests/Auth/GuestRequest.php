<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A request that starts a login session: it needs a session and nobody signed in yet.
 */
abstract class GuestRequest extends FormRequest
{
    /**
     * Sanctum only starts a session when the Origin or Referer header is one of SANCTUM_STATEFUL_DOMAINS.
     */
    public function authorize(): bool
    {
        abort_unless($this->hasSession(), 400, 'The Origin header is missing or not allowed.');
        abort_if($this->user('web') !== null, 409, 'You are already logged in.');

        return true;
    }

    protected function prepareForValidation(): void
    {
        $email = $this->input('email');

        if (is_string($email)) {
            $this->merge(['email' => mb_strtolower(trim($email))]);
        }
    }
}
