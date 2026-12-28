<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\DeleteAccountRequest;
use App\Http\Requests\Profile\UpdateNicknameRequest;
use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Resources\UserResource;
use App\Services\Auth\AuthService;
use App\Services\Users\UserAccountService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The signed-in player's own account.
 */
final class ProfileController extends Controller
{
    public function __construct(private readonly UserAccountService $accounts) {}

    public function show(Request $request): UserResource
    {
        return UserResource::make($request->user());
    }

    public function updateNickname(UpdateNicknameRequest $request): UserResource
    {
        return UserResource::make($this->accounts->changeNickname($request->user(), $request->validated('nickname')));
    }

    public function updatePassword(UpdatePasswordRequest $request): Response
    {
        $this->accounts->changePassword($request->user(), $request->validated('password'));

        return response()->noContent();
    }

    public function destroy(DeleteAccountRequest $request, AuthService $auth): Response
    {
        $auth->logoutAndDeleteAccount($request->user());
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
