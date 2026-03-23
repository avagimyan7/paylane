<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnauthorizedTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_me_requires_token(): void
    {
        $response = $this->getJson('/api/auth/me');
        $response->assertStatus(401);
    }

    public function test_logout_requires_token(): void
    {
        $response = $this->postJson('/api/auth/logout');
        $response->assertStatus(401);
    }

    public function test_checkout_requires_token(): void
    {
        $response = $this->postJson('/api/checkout', [
            'plan' => 'starter',
            'interval' => 'monthly',
        ]);
        $response->assertStatus(401);
    }

    public function test_subscription_requires_token(): void
    {
        $response = $this->getJson('/api/subscription');
        $response->assertStatus(401);
    }

    public function test_subscription_swap_requires_token(): void
    {
        $response = $this->postJson('/api/subscription/swap');
        $response->assertStatus(401);
    }

    public function test_subscription_cancel_requires_token(): void
    {
        $response = $this->postJson('/api/subscription/cancel');
        $response->assertStatus(401);
    }

    public function test_subscription_resume_requires_token(): void
    {
        $response = $this->postJson('/api/subscription/resume');
        $response->assertStatus(401);
    }

    public function test_billing_requires_token(): void
    {
        $response = $this->getJson('/api/billing');
        $response->assertStatus(401);
    }

    public function test_billing_portal_requires_token(): void
    {
        $response = $this->getJson('/api/billing/portal');
        $response->assertStatus(401);
    }

    public function test_invoices_requires_token(): void
    {
        $response = $this->getJson('/api/invoices');
        $response->assertStatus(401);
    }

    public function test_projects_list_requires_token(): void
    {
        $response = $this->getJson('/api/projects');
        $response->assertStatus(401);
    }

    public function test_projects_create_requires_token(): void
    {
        $response = $this->postJson('/api/projects', ['name' => 'Test']);
        $response->assertStatus(401);
    }

    public function test_projects_delete_requires_token(): void
    {
        $response = $this->deleteJson('/api/projects/1');
        $response->assertStatus(401);
    }

    public function test_plans_is_public(): void
    {
        $response = $this->getJson('/api/plans');
        $response->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_register_is_public(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Test',
            'email' => 'public@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);
        $response->assertStatus(201);
    }

    public function test_login_is_public(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'test@example.com',
            'password' => 'password',
        ]);
        // 401 is OK - it means login endpoint is accessible (just wrong credentials)
        $response->assertStatus(401);
    }
}
