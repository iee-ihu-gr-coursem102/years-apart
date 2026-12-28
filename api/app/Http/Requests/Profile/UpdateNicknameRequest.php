<?php

declare(strict_types=1);

namespace App\Http\Requests\Profile;

use App\Http\Requests\Concerns\HasAccountRules;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateNicknameRequest extends FormRequest
{
    use HasAccountRules;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['nickname' => $this->nicknameRules()];
    }
}
