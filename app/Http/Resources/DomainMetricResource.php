<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class DomainMetricResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'domain_id' => $this->domain_id,
            'dr' => $this->dr,
            'ur' => $this->ur,
            'backlinks_count' => $this->backlinks_count,
            'referring_domains' => $this->referring_domains,
            'traffic' => $this->traffic,
            'traffic_value' => $this->traffic_value,
            'organic_keywords' => $this->organic_keywords,
            'organic_keywords_top3' => $this->organic_keywords_top3,
            'organic_keywords_top10' => $this->organic_keywords_top10,
            'total_pages' => $this->total_pages,
            'indexed_pages' => $this->indexed_pages,
            'not_indexed_pages' => $this->not_indexed_pages,
            'indexed_percent' => $this->indexed_percent,
            'do_follow_links' => $this->do_follow_links,
            'no_follow_links' => $this->no_follow_links,
            'toxic_links' => $this->toxic_links,
            'good_links' => $this->good_links,
            'articles_count' => $this->articles_count,
            'pages_in_top' => $this->pages_in_top,
            'metric_date' => $this->metric_date->format('Y-m-d'),
            'source' => $this->source,

            // Дельты
            'dr_delta' => $this->dr_delta,
            'dr_change_label' => $this->dr_change_label,
            'dr_change_color' => $this->dr_change_color,
            'traffic_delta' => $this->traffic_delta,
            'traffic_change_label' => $this->traffic_change_label,
            'traffic_change_color' => $this->traffic_change_color,
            'backlinks_delta' => $this->backlinks_delta,

            // Связи
            'domain' => $this->whenLoaded('domain', function () {
                return [
                    'id' => $this->domain->id,
                    'name' => $this->domain->name,
                ];
            }),

            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
