// Domain types
export type DomainStatus = 'active' | 'dropped' | 'expired' | 'parked'

export interface Domain {
  id: number
  name: string
  status: {
    value: DomainStatus
    label: string
    color: string
  }
  registered_at: string | null
  expires_at: string | null
  age_days: number | null
  days_until_expiry: number | null
  is_expiring_soon: boolean
  recovered_at: string | null
  days_since_recovery: number | null
  monitor_enabled: boolean
  ahrefs_target: string | null
  tags: string[]
  notes: string | null
  ahrefs_last_error: string | null
  ahrefs_checked_at: string | null
  last_metric: DomainMetric | null
  last_metric_date: string | null
  project: {
    id: number
    name: string
    color: string
  } | null
  creator: {
    id: number
    name: string
  } | null
  created_at: string
  updated_at: string
  can: {
    update: boolean
    delete: boolean
  }
}

// Domain Metric types
export type MetricSource = 'ahrefs' | 'gsc' | 'screaming_frog' | 'manual'

export interface DomainMetric {
  id: number
  domain_id: number
  dr: number | null
  ur: number | null
  backlinks_count: number | null
  referring_domains: number | null
  traffic: number | null
  traffic_value: number | null
  organic_keywords: number | null
  organic_keywords_top3: number | null
  organic_keywords_top10: number | null
  total_pages: number | null
  indexed_pages: number | null
  not_indexed_pages: number | null
  indexed_percent: number | null
  do_follow_links: number | null
  no_follow_links: number | null
  toxic_links: number | null
  good_links: number | null
  articles_count: number | null
  pages_in_top: number | null
  impressions: number | null
  ahrefs_rank: number | null
  metric_date: string
  source: MetricSource
  // Deltas
  dr_delta: number | null
  ur_delta: number | null
  traffic_delta: number | null
  backlinks_delta: number | null
  organic_keywords_delta: number | null
  do_follow_links_delta: number | null
  no_follow_links_delta: number | null
  toxic_links_delta: number | null
  good_links_delta: number | null
  traffic_value_delta: number | null
  referring_domains_delta: number | null
  total_pages_delta: number | null
  indexed_pages_delta: number | null
  pages_in_top_delta: number | null
  articles_count_delta: number | null
  impressions_delta: number | null
  ahrefs_rank_delta: number | null
  // Computed change labels/colors (optional, derived on backend)
  dr_change_label?: string | null
  dr_change_color?: string | null
  traffic_change_label?: string | null
  traffic_change_color?: string | null
  domain?: {
    id: number
    name: string
  }
  created_at: string
  updated_at: string
}

// Project types
export interface Project {
  id: number
  name: string
  color: string
  description: string | null
  settings: Record<string, unknown>
  domains_count?: number
  creator: {
    id: number
    name: string
  }
  created_at: string
  updated_at: string
  can: {
    update: boolean
    delete: boolean
  }
}

// Filters
export interface DomainFilters {
  search?: string
  status?: DomainStatus
  project_id?: number
  monitor_enabled?: boolean
  tags?: string[]
  sort_by?: string
  sort_dir?: 'asc' | 'desc'
  page?: number
  per_page?: number
  all?: boolean
}

export interface DomainsResponse {
  data: Domain[]
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
}

export interface DomainStatsResponse {
  total: number
  active: number
  monitoring: number
  expiring_soon: number
}

// Create/Update types
export type CreateDomainData = Omit<Domain,
  | 'id'
  | 'status'
  | 'age_days'
  | 'days_until_expiry'
  | 'is_expiring_soon'
  | 'days_since_recovery'
  | 'last_metric'
  | 'project'
  | 'creator'
  | 'created_at'
  | 'updated_at'
  | 'can'
> & {
  status?: DomainStatus
  project_id?: number
} & Partial<Pick<Domain,
  | 'registered_at'
  | 'expires_at'
  | 'monitor_enabled'
  | 'ahrefs_target'
  | 'tags'
  | 'notes'
  | 'ahrefs_last_error'
  | 'ahrefs_checked_at'
>>

export type CreateProjectData = Omit<Project,
  | 'id'
  | 'domains_count'
  | 'creator'
  | 'created_at'
  | 'updated_at'
  | 'can'
>
