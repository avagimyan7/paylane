<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\PlanService;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class ProjectLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_free_user_can_create_up_to_3_projects(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 3; $i++) {
            $response = $this->actingAs($user)
                ->postJson('/api/projects', ['name' => "Project {$i}"]);

            $response->assertStatus(201);
        }

        $this->assertSame(3, $user->projects()->count());
    }

    public function test_free_user_cannot_exceed_limit(): void
    {
        $user = User::factory()->create();

        // Create 3 projects first
        for ($i = 1; $i <= 3; $i++) {
            $user->projects()->create(['name' => "Project {$i}"]);
        }

        $response = $this->actingAs($user)
            ->postJson('/api/projects', ['name' => 'Project 4']);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'You have reached the project limit for your plan (3 projects).',
            ]);
    }

    public function test_user_can_list_projects(): void
    {
        $user = User::factory()->create();
        $user->projects()->create(['name' => 'My Project']);

        $response = $this->actingAs($user)
            ->getJson('/api/projects');

        $response->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_user_can_delete_project(): void
    {
        $user = User::factory()->create();
        $project = $user->projects()->create(['name' => 'To Delete']);

        $response = $this->actingAs($user)
            ->deleteJson("/api/projects/{$project->id}");

        $response->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    }

    public function test_user_cannot_delete_other_users_project(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $project = $user1->projects()->create(['name' => 'Not yours']);

        $response = $this->actingAs($user2)
            ->deleteJson("/api/projects/{$project->id}");

        $response->assertStatus(404);
    }
}
