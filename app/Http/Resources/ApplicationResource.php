<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApplicationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'approval_status' => $this->approval_status,
            'new_date' => $this->new_date->format('Y-m-d'),
            'new_clock_in' => $this->clock_in,
            'new_clock_out' => $this->clock_out,
            'comment' => $this->comment,
        ];
    }
}
