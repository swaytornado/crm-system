<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'legal_name' => $this->legal_name,
            'inn' => $this->inn,
            'website' => $this->website,
            'email' => $this->email,
            'phone' => $this->phone,
            'employees_count' => $this->employees_count,
            'industry' => $this->industry,
            'status' => $this->status,
            'description' => $this->description,
            'custom_fields' => $this->custom_fields ?? [],
            'owner' => new UserResource($this->whenLoaded('owner')),
            'primary_contact' => new ContactResource($this->whenLoaded('primaryContact')),
            'total_contacts' => $this->contacts_count ?? 0,
            'total_deals' => $this->deals_count ?? 0,
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
            'can' => [
                'update' => $request->user()->can('update', $this),
                'delete' => $request->user()->can('delete', $this),
            ],
        ];
    }
}
