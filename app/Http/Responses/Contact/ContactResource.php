<?php

namespace App\Http\Resources;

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
            'status' => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
                'color' => $this->status->color(),
            ],
            'custom_fields' => $this->custom_fields ?? [],
            'tags' => $this->tags ?? [],
            'company' => $this->company ? new \App\Http\Resources\CompanyResource($this->company) : null,
            'primary_contact' => $this->primary_contact ? new \App\Http\Resources\Contact\ContactResource($this->primary_contact) : null,
            'assignee' => $this->assignee ? new \App\Http\Resources\User\UserResource($this->assignee) : null,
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
