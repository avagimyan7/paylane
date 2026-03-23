<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\PlanService;
use Tests\TestCase;

class PlanServiceTest extends TestCase
{
    private PlanService $planService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->planService = new PlanService();
    }

    public function test_free_plan_has_limit_of_3(): void
    {
        $this->assertSame(3, $this->planService->getProjectLimit('free'));
    }

    public function test_starter_plan_has_limit_of_10(): void
    {
        $this->assertSame(10, $this->planService->getProjectLimit('starter'));
    }

    public function test_pro_plan_has_no_limit(): void
    {
        $this->assertNull($this->planService->getProjectLimit('pro'));
    }

    public function test_free_plan_has_no_analytics(): void
    {
        $this->assertFalse($this->planService->hasAnalytics('free'));
    }

    public function test_starter_plan_has_basic_analytics(): void
    {
        $this->assertSame('basic', $this->planService->hasAnalytics('starter'));
    }

    public function test_pro_plan_has_full_analytics(): void
    {
        $this->assertSame('full', $this->planService->hasAnalytics('pro'));
    }

    public function test_all_plans_returns_three_plans(): void
    {
        $plans = $this->planService->all();

        $this->assertCount(3, $plans);
    }

    public function test_get_features_returns_correct_structure(): void
    {
        $features = $this->planService->getFeatures('pro');

        $this->assertArrayHasKey('project_limit', $features);
        $this->assertArrayHasKey('analytics', $features);
        $this->assertNull($features['project_limit']);
        $this->assertSame('full', $features['analytics']);
    }

    public function test_is_valid_plan_rejects_free(): void
    {
        $this->assertFalse($this->planService->isValidPlan('free'));
    }

    public function test_is_valid_plan_accepts_starter(): void
    {
        $this->assertTrue($this->planService->isValidPlan('starter'));
    }

    public function test_is_valid_plan_accepts_pro(): void
    {
        $this->assertTrue($this->planService->isValidPlan('pro'));
    }

    public function test_is_valid_plan_rejects_unknown(): void
    {
        $this->assertFalse($this->planService->isValidPlan('enterprise'));
    }

    public function test_unknown_plan_returns_default_limit(): void
    {
        $this->assertSame(3, $this->planService->getProjectLimit('nonexistent'));
    }
}
