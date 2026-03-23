<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'pm_type' => $this->pm_type,
            'pm_last_four' => $this->pm_last_four,
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
