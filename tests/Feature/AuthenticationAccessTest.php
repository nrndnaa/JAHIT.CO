<?php

namespace Tests\Feature;

use Tests\TestCase;

class AuthenticationAccessTest extends TestCase
{
    public function test_guests_are_redirected_from_protected_pages(): void
    {
        foreach (['dashboard', 'tracking.index', 'tailor.orders.index'] as $route) {
            $this->get(route($route))->assertRedirect(route('login.show'));
        }
    }
}
