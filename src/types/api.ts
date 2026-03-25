export type User = {
  id: number;
  first_name: string;
  last_name: string;
  email: string;
  phone?: string;
  avatar_url?: string;
  timezone: string;
  locale: string;
  last_login_at?: string;
  created_at: string;
  roles: string[];
  permissions: string[];
  full_name: string;
};

export type Company = {
  id: number;
  name: string;
  legal_name?: string;
  inn?: string;
  kpp?: string;
  ogrn?: string;
  website?: string;
  email?: string;
  phone?: string;
  fax?: string;
  employees_count?: number;
  industry?: string;
  type?: string;
  status: 'lead' | 'prospect' | 'customer' | 'partner' | 'inactive';
  description?: string;
  custom_fields?: Record<string, any>;
  location?: { lat: number; lng: number } | null;
  owner_id: number;
  owner?: {
    id: number;
    first_name: string;
    last_name: string;
  };
  created_at: string;
  updated_at: string;
};

export type Contact = {
  id: number;
  first_name: string;
  middle_name?: string;
  last_name: string;
  email?: string;
  phone?: string;
  mobile?: string;
  birth_date?: string;
  gender?: 'male' | 'female' | 'other';
  position?: string;
  address?: string;
  city?: string;
  region?: string;
  postal_code?: string;
  country_code: string;
  social_links?: Record<string, any>;
  description?: string;
  custom_fields?: Record<string, any>;
  last_contacted_at?: string;
  owner_id: number;
  owner?: {
    id: number;
    first_name: string;
    last_name: string;
  };
  company_id?: number;
  company?: {
    id: number;
    name: string;
  };
  created_at: string;
  updated_at: string;
  full_name: string;
  initials: string;
};

export type Deal = {
  id: number;
  title: string;
  amount: number;
  currency: string;
  probability: number;
  status: 'open' | 'won' | 'lost' | 'on_hold' | 'cancelled';
  expected_close_date?: string;
  actual_close_date?: string;
  source?: string;
  description?: string;
  custom_fields?: Record<string, any>;
  owner_id: number;
  owner?: {
    id: number;
    first_name: string;
    last_name: string;
  };
  contact_id?: number;
  contact?: {
    id: number;
    first_name: string;
    last_name: string;
  };
  company_id?: number;
  company?: {
    id: number;
    name: string;
  };
  pipeline_id: number;
  pipeline?: {
    id: number;
    name: string;
  };
  pipeline_stage_id: number;
  stage?: {
    id: number;
    name: string;
    color: string;
  };
  created_at: string;
  updated_at: string;
  weighted_amount: number; // computed
  is_won: boolean;
  is_lost: boolean;
};

export type Pipeline = {
  id: number;
  name: string;
  description?: string;
  stages: PipelineStage[];
  is_active: boolean;
  sort_order: number;
  created_at: string;
  updated_at: string;
};

export type PipelineStage = {
  id: number;
  pipeline_id: number;
  name: string;
  slug: string;
  description?: string;
  sort_order: number;
  is_won_stage: boolean;
  is_lost_stage: boolean;
  settings: {
    probability: number;
    color: string;
  };
  created_at: string;
  updated_at: string;
  deals_count?: number;
};

export type Task = {
  id: number;
  title: string;
  description?: string;
  type: 'call' | 'email' | 'meeting' | 'task' | 'follow_up' | 'reminder' | 'other';
  priority: 'low' | 'normal' | 'high' | 'urgent';
  status: 'pending' | 'in_progress' | 'completed' | 'cancelled' | 'deferred';
  creator_id: number;
  creator?: {
    id: number;
    first_name: string;
    last_name: string;
  };
  assignee_id?: number;
  assignee?: {
    id: number;
    first_name: string;
    last_name: string;
  };
  deal_id?: number;
  contact_id?: number;
  company_id?: number;
  due_date?: string;
  started_at?: string;
  completed_at?: string;
  estimated_duration_minutes?: number;
  actual_duration_minutes?: number;
  is_recurring: boolean;
  recurrence_rule?: Record<string, any>;
  custom_fields?: Record<string, any>;
  created_at: string;
  updated_at: string;
};

export type Activity = {
  id: number;
  user_id: number;
  user?: {
    id: number;
    first_name: string;
    last_name: string;
  };
  subject_id: number;
  subject_type: string;
  subject?: any;
  type: 'call' | 'email' | 'meeting' | 'note' | 'task' | 'document' | 'status_change' | 'custom';
  title: string;
  description?: string;
  metadata?: Record<string, any>;
  occurred_at: string;
  duration_seconds?: number;
  duration_formatted?: string;
  created_at: string;
  updated_at: string;
};

export type Tag = {
  id: number;
  name: string;
  slug: string;
  color: string;
  description?: string;
  created_at: string;
  updated_at: string;
  count?: number;
};

export type Note = {
  id: number;
  author_id: number;
  author?: {
    id: number;
    first_name: string;
    last_name: string;
  };
  notable_id: number;
  notable_type: string;
  notable?: any;
  content: string;
  visibility: 'private' | 'team' | 'public';
  attachments?: any[];
  custom_fields?: Record<string, any>;
  created_at: string;
  updated_at: string;
};

export type Document = {
  id: number;
  name: string;
  filename: string;
  mime_type: string;
  file_size: number;
  file_size_formatted: string;
  file_type: 'pdf' | 'doc' | 'docx' | 'xls' | 'xlsx' | 'image' | 'archive' | 'other';
  storage_path: string;
  storage_driver: string;
  hash: string;
  category: 'contract' | 'proposal' | 'invoice' | 'specification' | 'presentation' | 'other';
  document_date?: string;
  expiry_date?: string;
  is_signed: boolean;
  signed_at?: string;
  description?: string;
  metadata?: Record<string, any>;
  versions?: any[];
  owner_id: number;
  owner?: {
    id: number;
    first_name: string;
    last_name: string;
  };
  deal_id?: number;
  contact_id?: number;
  company_id?: number;
  created_at: string;
  updated_at: string;
  is_expired: boolean;
  extension: string;
};
