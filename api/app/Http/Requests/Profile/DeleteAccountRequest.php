<?php

declare(strict_types=1);

namespace App\Http\Requests\Profile;

use App\Http\Requests\Concerns\HasAccountRules;
use Illuminate\Foundation\Http\FormRequest;

final class DeleteAccountRequest extends FormRequest
{
    use HasAccountRules;

    /**
     * A GitHub-only account has no password to confirm.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return $this->user()->hasPassword() ? ['current_password' => $this->currentPasswordRules()] : [];
    }
}
