<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class DomainResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'status' => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
                'color' => $this->status->color(),
            ],
            'registered_at' => $this->registered_at?->format('Y-m-d'),
            'expires_at' => $this->expires_at?->format('Y-m-d'),
            'age_days' => $this->age_days,
            'days_until_expiry' => $this->days_until_expiry,
            'is_expiring_soon' => $this->is_expiring_soon,
            'recovered_at' => $this->recovered_at?->format('Y-m-d'),
            'days_since_recovery' => $this->days_since_recovery,
            'monitor_enabled' => $this->monitor_enabled,
            'ahrefs_target' => $this->ahrefs_target,
            'tags' => $this->tags ?? [],
            'notes' => $this->notes,
            'ahrefs_last_error' => $this->ahrefs_last_error,
            'ahrefs_checked_at' => $this->ahrefs_checked_at?->toIso8601String(),

            // Метрики из последнего сбора
            'last_metric' => $this->whenNotNull($this->last_metric, function () {
                return new DomainMetricResource($this->last_metric);
            }),
            'last_metric_date' => $this->last_metric?->metric_date?->format('Y-m-d'),

            // Связи
            'project' => $this->whenLoaded('project', function () {
                return $this->project ? [
                    'id' => $this->project->id,
                    'name' => $this->project->name,
                    'color' => $this->project->color,
                ] : null;
            }),
            'creator' => $this->whenLoaded('creator', function () {
                return $this->creator ? [
                    'id' => $this->creator->id,
                    'name' => $this->creator->name,
                ] : null;
            }),

            // Мета
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),

            // Разрешения
            'can' => [
                'update' => $request->user()?->can('update', $this->resource),
                'delete' => $request->user()?->can('delete', $this->resource),
            ],
        ];
    }
}
