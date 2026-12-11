<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    public function test_unknown_route_renders_error_page_when_debug_is_off()
    {
        config(['app.debug' => false]);

        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Error')
                ->where('status', 404));
    }

    public function test_unknown_route_keeps_default_response_when_debug_is_on()
    {
        config(['app.debug' => true]);

        $this->get('/halaman-yang-tidak-ada')->assertNotFound();
    }

    public function test_login_page_renders_without_password_reset_link()
    {
        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login')
                ->where('status', null)
                ->missing('canResetPassword'));
    }

    public function test_registration_and_email_password_reset_routes_are_absent()
    {
        foreach (['/register', '/forgot-password', '/reset-password/token', '/email/verify'] as $uri) {
            $this->get($uri)->assertNotFound();
        }
    }
}
