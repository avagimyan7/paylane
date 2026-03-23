<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\User;
use App\Services\PlanService;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionServiceTest extends TestCase
{
    use RefreshDatabase;

    private SubscriptionService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new SubscriptionService(new PlanService());
    }

    public function test_get_current_plan_returns_free_for_unsubscribed_user(): void
    {
        $user = User::factory()->create();

        $this->assertSame('free', $this->service->getCurrentPlan($user));
    }

    public function test_swap_throws_on_invalid_plan(): void
    {
        $user = User::factory()->create();

        $this->expectException(\InvalidArgumentException::class);
        $this->service->swap($user, 'nonexistent', 'monthly');
    }

    public function test_swap_throws_when_downgrade_exceeds_limit(): void
    {
        $user = User::factory()->create();

        // Create 5 projects (exceeds starter limit of 10 — but for "free" limit of 3)
        for ($i = 0; $i < 5; $i++) {
            $user->projects()->create(['name' => "Project {$i}"]);
        }

        // Set env so starter monthly has a price ID
        config(['services.stripe.prices.starter.monthly' => 'price_starter_monthly']);

        // This should throw because 5 projects > starter limit? No, 5 < 10
        // Let's test with free plan limit scenario
        // Actually, for unit test without Stripe, we test the validation logic
        // Create 11 projects to exceed starter limit
        for ($i = 5; $i < 11; $i++) {
            $user->projects()->create(['name' => "Project {$i}"]);
        }

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Cannot downgrade');
        $this->service->swap($user, 'starter', 'monthly');
    }

    public function test_should_have_trial_for_new_user(): void
    {
        $user = User::factory()->create();

        // Use reflection to test private method
        $reflection = new \ReflectionMethod($this->service, 'shouldHaveTrial');
        $reflection->setAccessible(true);

        $this->assertTrue($reflection->invoke($this->service, $user));
    }
}
