<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_plans(): void
    {
        $response = $this->getJson('/api/plans');

        $response->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonCount(3, 'data');
    }

    public function test_plans_contain_expected_fields(): void
    {
        $response = $this->getJson('/api/plans');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => ['name', 'slug', 'project_limit', 'analytics', 'prices', 'stripe_prices'],
                ],
            ]);
    }
}
