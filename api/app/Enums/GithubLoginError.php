<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Why a GitHub login failed. The value is sent to the login page as /auth?error=…
 */
enum GithubLoginError: string
{
    case Unavailable = 'github_unavailable';
    case Cancelled = 'github_cancelled';
    case EmailUnverified = 'github_email_unverified';
    case AccountConflict = 'github_account_conflict';
    case Failed = 'github_failed';
}
