<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubscriptionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->name,
            'stripe_status' => $this->stripe_status,
            'stripe_price' => $this->stripe_price,
            'on_trial' => $this->onTrial(),
            'trial_ends_at' => $this->trial_ends_at?->toDateTimeString(),
            'ends_at' => $this->ends_at?->toDateTimeString(),
            'canceled' => $this->canceled(),
            'on_grace_period' => $this->onGracePeriod(),
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
