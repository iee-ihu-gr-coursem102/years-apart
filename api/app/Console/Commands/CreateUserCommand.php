<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\DTOs\Users\NewUserData;
use App\Services\Users\UserAccountService;
use Closure;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\PromptsForMissingInput;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Creates a user (optionally an administrator). Any argument left out is asked for interactively.
 */
final class CreateUserCommand extends Command implements PromptsForMissingInput
{
    protected $signature = 'app:create-user
        {nickname : The display nickname}
        {email : The email address used to sign in}
        {password : The password (at least 8 characters)}
        {is_admin : Whether the user is an administrator (yes/no)}';

    protected $description = 'Create a user account, optionally with access to the /admin panel';

    public function handle(UserAccountService $accounts): int
    {
        $isAdmin = $this->isAdminArgument();
        $errors = $this->validationErrors();

        if ($isAdmin === null) {
            $errors[] = 'The is_admin argument must be yes or no.';
        }

        if ($errors !== []) {
            array_map(fn (string $error) => $this->components->error($error), $errors);

            return self::FAILURE;
        }

        $user = $accounts->create($this->newUserData($isAdmin));
        $this->components->info(sprintf('%s [%s] created.', $isAdmin ? 'Administrator' : 'User', $user->email));

        return self::SUCCESS;
    }

    /**
     * Prompts used when an argument is missing. Each one validates its answer and asks again if it is invalid.
     *
     * @return array<string, callable(): (string|bool)>
     */
    protected function promptForMissingArgumentsUsing(): array
    {
        return [
            'nickname' => fn (): string => text('Nickname', required: true, validate: fn (string $value) => $this->fieldError('nickname', $value)),
            'email' => fn (): string => text('Email address', required: true, validate: fn (string $value) => $this->fieldError('email', $value)),
            'password' => fn (): string => password('Password', required: true, validate: fn (string $value) => $this->fieldError('password', $value)),
            'is_admin' => fn (): bool => confirm('Make this user an administrator?', default: false),
        ];
    }

    /**
     * @return array<string, list<string|Closure>>
     */
    private function rules(): array
    {
        return [
            'nickname' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', $this->emailNotTaken(...)],
            'password' => ['required', 'string', 'min:8', 'max:255'],
        ];
    }

    /**
     * Uniqueness is checked through the service layer, not with a database validation rule.
     *
     * @param  Closure(string): void  $fail
     */
    private function emailNotTaken(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && app(UserAccountService::class)->isEmailTaken($value)) {
            $fail('The email has already been taken.');
        }
    }

    private function fieldError(string $field, string $value): ?string
    {
        $validator = Validator::make([$field => $value], [$field => $this->rules()[$field]]);

        return $validator->errors()->first($field) ?: null;
    }

    /**
     * @return list<string>
     */
    private function validationErrors(): array
    {
        $input = [
            'nickname' => $this->argument('nickname'),
            'email' => $this->argument('email'),
            'password' => $this->argument('password'),
        ];

        return Validator::make($input, $this->rules())->errors()->all();
    }

    /**
     * True/false from the confirm prompt, or yes/no, true/false, 1/0 typed on the command line; null if unrecognised.
     */
    private function isAdminArgument(): ?bool
    {
        $value = $this->argument('is_admin');

        return is_bool($value) ? $value : filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    }

    private function newUserData(bool $isAdmin): NewUserData
    {
        return new NewUserData(
            nickname: (string) $this->argument('nickname'),
            email: (string) $this->argument('email'),
            password: (string) $this->argument('password'),
            isAdmin: $isAdmin,
        );
    }
}
