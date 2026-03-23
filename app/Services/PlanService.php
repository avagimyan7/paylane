<?php

declare(strict_types=1);

namespace App\Services;

class PlanService
{
    public const PLANS = [
        'free' => [
            'name' => 'Free',
            'slug' => 'free',
            'project_limit' => 3,
            'analytics' => false,
            'prices' => [],
        ],
        'starter' => [
            'name' => 'Starter',
            'slug' => 'starter',
            'project_limit' => 10,
            'analytics' => 'basic',
            'prices' => [
                'monthly' => ['amount' => 900, 'label' => '$9/mo'],
                'yearly' => ['amount' => 9000, 'label' => '$90/year'],
            ],
        ],
        'pro' => [
            'name' => 'Pro',
            'slug' => 'pro',
            'project_limit' => null,
            'analytics' => 'full',
            'prices' => [
                'monthly' => ['amount' => 2900, 'label' => '$29/mo'],
                'yearly' => ['amount' => 29000, 'label' => '$290/year'],
            ],
        ],
    ];

    public function all(): array
    {
        $plans = [];

        foreach (self::PLANS as $slug => $plan) {
            $plans[] = array_merge($plan, [
                'stripe_prices' => $this->getStripePrices($slug),
            ]);
        }

        return $plans;
    }

    public function getProjectLimit(string $plan): ?int
    {
        if (! isset(self::PLANS[$plan])) {
            return 3;
        }

        return self::PLANS[$plan]['project_limit'];
    }

    public function hasAnalytics(string $plan): bool|string
    {
        return self::PLANS[$plan]['analytics'] ?? false;
    }

    public function getFeatures(string $plan): array
    {
        $config = self::PLANS[$plan] ?? self::PLANS['free'];

        return [
            'project_limit' => $config['project_limit'],
            'analytics' => $config['analytics'],
        ];
    }

    public function getStripePriceId(string $plan, string $interval): ?string
    {
        $key = strtoupper("STRIPE_{$plan}_{$interval}_PRICE_ID");

        return config("services.stripe.prices.{$plan}.{$interval}") ?: env($key);
    }

    public function getPlanByPriceId(string $priceId): ?string
    {
        foreach (['starter', 'pro'] as $plan) {
            foreach (['monthly', 'yearly'] as $interval) {
                if ($this->getStripePriceId($plan, $interval) === $priceId) {
                    return $plan;
                }
            }
        }

        return null;
    }

    public function getStripePrices(string $plan): array
    {
        $prices = [];

        foreach (['monthly', 'yearly'] as $interval) {
            $priceId = $this->getStripePriceId($plan, $interval);
            if ($priceId) {
                $prices[$interval] = $priceId;
            }
        }

        return $prices;
    }

    public function isValidPlan(string $plan): bool
    {
        return isset(self::PLANS[$plan]) && $plan !== 'free';
    }
}
