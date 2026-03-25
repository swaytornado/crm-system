<?php

namespace App\Http\Resources\Contact;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonResource;

class ContactResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'full_name' => trim("{$this->first_name} {$this->last_name}"),
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'middle_name' => $this->middle_name ?? null,
            'email' => $this->email,
            'phone' => $this->phone,
            'position' => $this->position,
            'telegram' => $this->telegram,
            'birthdate' => $this->birthdate?->toIsoString(): null,
            'description' => $this->description,
            'status' => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
                'color' => $this->status->color(),
            ],
            'custom_fields' => $this->custom_fields ?? [],
            'tags' => $this->tags ?? [],
            'company' => new CompanyResource($this->whenLoaded('company')),
            'primary_contact' => new ContactResource($this->whenLoaded('primaryContact')),
            'assignee' => new UserResource($this->whenLoaded('assignee')),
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
