<?php

declare(strict_types=1);

use App\Models\User;

it('lets an administrator open the admin panel', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->get('/admin')->assertOk();
});

it('returns 403 to a signed-in user who is not an administrator', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/admin')->assertForbidden();
});

it('redirects a guest to the admin login page', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});
