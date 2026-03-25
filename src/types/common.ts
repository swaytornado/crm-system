export interface PaginatedResponse<T> {
  data: T[];
  total: number;
  page: number;
  per_page: number;
  total_pages: number;
  has_more_pages: boolean;
  from: number;
  to: number;
  links: {
    first: string | null;
    last: string | null;
    prev: string | null;
    next: string | null;
  };
}

export interface ApiResponse<T = any, E = Error> {
  data?: T;
  message?: string;
  status: 'success' | 'error';
  error?: E;
}

export interface SelectOption<T extends string | number = string> {
  label: string;
  value: T;
  disabled?: boolean;
  group?: string;
}
