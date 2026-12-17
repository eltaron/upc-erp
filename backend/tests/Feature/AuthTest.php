<?php

namespace Tests\Feature;

use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_guests_are_redirected_to_the_right_login(): void
    {
        $this->get('/erp/dashboard')->assertRedirect('/erp/login');
        $this->get('/erp/invoices')->assertRedirect('/erp/login');
        $this->get('/portal/dashboard')->assertRedirect('/portal/login');
        $this->get('/portal/invoices')->assertRedirect('/portal/login');
        $this->api('GET', '/erp/api/invoices')->assertUnauthorized();
        $this->api('GET', '/portal/api/jobs')->assertUnauthorized();
    }

    public function test_staff_login_and_logout(): void
    {
        $this->post('/erp/login', ['email' => 'admin@ultra-progress.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest('web');

        $this->post('/erp/login', ['email' => 'admin@ultra-progress.com', 'password' => 'admin123'])->assertRedirect('/erp/dashboard');
        $this->assertAuthenticated('web');
        $this->assertDatabaseHas('activity_log', ['action' => 'login']);

        $this->post('/erp/logout')->assertRedirect('/erp/login');
        $this->assertGuest('web');
    }

    public function test_inactive_staff_cannot_login(): void
    {
        $this->staff('sales')->update(['status' => 'inactive']);
        $this->post('/erp/login', ['email' => 'sales@ultra-progress.com', 'password' => 'sales123'])->assertSessionHasErrors('email');
        $this->assertGuest('web');
    }

    public function test_client_login_requires_portal_access(): void
    {
        $this->post('/portal/login', ['email' => 'client@bunat.sa', 'password' => 'client123'])->assertRedirect('/portal/dashboard');
        $this->assertAuthenticated('client');
        $this->assertGuest('web');   // separate guards

        $this->post('/portal/logout');
        $this->client()->update(['portal_access' => false]);
        $this->post('/portal/login', ['email' => 'client@bunat.sa', 'password' => 'client123'])->assertSessionHasErrors('email');
        $this->assertGuest('client');
    }

    public function test_staff_cannot_reach_portal_with_staff_session(): void
    {
        $this->actingAs($this->staff(), 'web')->get('/portal')->assertRedirect('/portal/login');
    }
}
