<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class A11yReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'target_url' => $this->target_url,
            'status' => $this->status,
            'score' => $this->score,
            'issues' => $this->issues,
            'created_at' => $this->created_at,
        ];
    }
}
