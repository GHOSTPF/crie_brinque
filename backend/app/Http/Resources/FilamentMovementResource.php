<?php

namespace App\Http\Resources;

use App\Models\FilamentMovement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin FilamentMovement
 */
class FilamentMovementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'filament_id' => $this->filament_id,
            'print_job_id' => $this->print_job_id,
            'grams' => (float) $this->grams,
            'balance_after_grams' => (float) $this->balance_after_grams,
            'reason' => $this->reason,
            'user' => $this->whenLoaded('user', fn () => $this->user?->name),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
