<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Project;
use App\Models\User;
use App\Models\WebhookLog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Pro user
        $proUser = User::create([
            'name' => 'Pro User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'stripe_id' => 'cus_pro_demo',
            'pm_type' => 'visa',
            'pm_last_four' => '4242',
        ]);

        Project::factory()->count(5)->create(['user_id' => $proUser->id]);

        // Starter user
        $starterUser = User::create([
            'name' => 'Starter User',
            'email' => 'starter@example.com',
            'password' => Hash::make('password'),
            'stripe_id' => 'cus_starter_demo',
            'pm_type' => 'visa',
            'pm_last_four' => '1234',
        ]);

        Project::factory()->count(3)->create(['user_id' => $starterUser->id]);

        // Free user
        $freeUser = User::create([
            'name' => 'Free User',
            'email' => 'free@example.com',
            'password' => Hash::make('password'),
        ]);

        Project::factory()->count(2)->create(['user_id' => $freeUser->id]);

        // Demo webhook logs
        WebhookLog::create([
            'stripe_event_id' => 'evt_demo_001',
            'type' => 'customer.subscription.created',
            'payload' => ['demo' => true, 'customer' => 'cus_pro_demo'],
            'processed_at' => now(),
        ]);

        WebhookLog::create([
            'stripe_event_id' => 'evt_demo_002',
            'type' => 'invoice.payment_succeeded',
            'payload' => ['demo' => true, 'customer' => 'cus_pro_demo'],
            'processed_at' => now(),
        ]);

        WebhookLog::create([
            'stripe_event_id' => 'evt_demo_003',
            'type' => 'customer.subscription.created',
            'payload' => ['demo' => true, 'customer' => 'cus_starter_demo'],
            'processed_at' => now(),
        ]);
    }
}
