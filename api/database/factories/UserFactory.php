<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nickname' => fake()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * An administrator. `is_admin` is not fillable, so it is force-filled.
     */
    public function admin(): static
    {
        return $this->afterMaking(fn (User $user) => $user->forceFill(['is_admin' => true]));
    }

    /**
     * A passwordless account created through GitHub OAuth.
     */
    public function githubOnly(): static
    {
        return $this->state(fn (array $attributes) => [
            'password' => null,
            'github_id' => (string) fake()->unique()->numberBetween(1_000_000, 999_999_999),
        ]);
    }
}
