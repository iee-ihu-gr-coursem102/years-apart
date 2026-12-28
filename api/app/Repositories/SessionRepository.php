<?php

declare(strict_types=1);

namespace App\Repositories;

use Illuminate\Support\Facades\DB;

/**
 * Login sessions (SESSION_DRIVER=database). The table has no model.
 */
final class SessionRepository
{
    public function deleteForUser(int $userId): void
    {
        DB::table('sessions')->where('user_id', $userId)->delete();
    }
}
