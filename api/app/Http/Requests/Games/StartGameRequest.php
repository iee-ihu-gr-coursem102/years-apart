<?php

declare(strict_types=1);

namespace App\Http\Requests\Games;

use App\Services\Categories\CategoryService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A member chooses one playable category, or plays all of them with `all`, null or no category. A guest must not choose any.
 */
final class StartGameRequest extends FormRequest
{
    /**
     * @return array<string, list<string|Closure>>
     */
    public function rules(): array
    {
        if ($this->user('sanctum') === null) {
            return ['category_slug' => ['prohibited'], 'category_id' => ['prohibited']];
        }

        return ['category_slug' => ['bail', 'nullable', 'string', $this->playable(...)]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'prohibited' => 'Guests cannot choose a category.',
        ];
    }

    /**
     * Checked through the service layer, not with a database validation rule.
     *
     * @param  Closure(string): mixed  $fail
     */
    private function playable(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value !== CategoryService::ALL && ! app(CategoryService::class)->isPlayable($value)) {
            $fail('This category does not exist or cannot be played.');
        }
    }
}
