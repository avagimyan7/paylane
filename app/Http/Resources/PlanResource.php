<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'name' => $this['name'],
            'slug' => $this['slug'],
            'project_limit' => $this['project_limit'],
            'analytics' => $this['analytics'],
            'prices' => $this['prices'],
            'stripe_prices' => $this['stripe_prices'],
        ];
    }
}
