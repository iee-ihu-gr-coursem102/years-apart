<?php

declare(strict_types=1);

namespace App\Http\Requests\Games;

use Illuminate\Foundation\Http\FormRequest;

final class AnswerRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['artifact_id' => ['bail', 'required', 'integer']];
    }
}
