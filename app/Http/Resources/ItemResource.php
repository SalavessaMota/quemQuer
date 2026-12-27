<?php

namespace App\Http\Resources;

use App\Models\Item;
use App\Models\ItemPhoto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Item
 */
class ItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'category' => $this->category->toOption(),
            'condition' => $this->condition->toOption(),
            'district' => $this->district->toOption(),
            'locality' => $this->locality,
            'status' => $this->status->toOption(),
            'review' => $this->review_status->toOption(),
            'removal_reason' => $this->when(
                $request->user() !== null && ($this->isOwnedBy($request->user()) || $request->user()->is_admin),
                $this->removal_reason,
            ),
            'published' => $this->created_at->diffForHumans(),
            'photos' => $this->whenLoaded('photos', fn (): array => $this->photos
                ->map(fn (ItemPhoto $photo): array => ['id' => $photo->id, 'url' => $photo->url])
                ->all()),
            'donor' => $this->whenLoaded('user', fn (): array => [
                'id' => $this->user->id,
                'name' => $this->user->firstName(),
            ]),
            'pending_interests' => $this->whenCounted('pendingInterests'),
        ];
    }
}
