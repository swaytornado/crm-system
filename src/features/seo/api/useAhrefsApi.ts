import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query'
import { useAuthStore } from '@/stores/authStore'
import axios from 'axios'

// Create separate client for Ahrefs API (external)
const createAhrefsClient = () => {
  const client = axios.create({
    baseURL: 'https://api.ahrefs.com/v3',
    timeout: 60000, // 60 seconds for external API
    headers: {
      'Content-Type': 'application/json',
    },
  })

  client.interceptors.request.use((config) => {
    // Get Ahrefs API key from auth store or settings
    const authStore = useAuthStore.getState()
    const ahrefsApiKey = authStore.user?.ahrefs_api_key || localStorage.getItem('ahrefs_api_key')

    if (ahrefsApiKey) {
      config.headers.Authorization = `Bearer ${ahrefsApiKey}`
    } else {
      console.warn('Ahrefs API key not found')
    }

    return config
  })

  return client
}

const ahrefsClient = createAhrefsClient()

// Ahrefs API v3 endpoints response types
export interface AhrefsDomainRatingHistoryEntry {
  date: string
  domain_rating: number
  backlinks: number
  referring_domains: number
}

export interface AhrefsUrlRatingHistoryEntry {
  date: string
  url_rating: number
  backlinks: number
  referring_domains: number
}

export interface AhrefsRefdomainsHistoryEntry {
  date: string
  referring_domains: number
  new_backlinks: number
  lost_backlinks: number
}

export interface AhrefsPagesHistoryEntry {
  date: string
  traffic: number
  traffic_value: number | null
  pages: number
  url: string
}

export interface AhrefsTopPage {
  url: string
  traffic: number
  traffic_value: number | null
  traffic_percent: number
  top_keyword: string
  top_keyword_volume: number | null
  top_keyword_position: number | null
  top_keyword_country: string | null
  page_type: string | null
  referring_domains: number
  backlinks: number
  keywords: number
  impressions: number
}

export interface AhrefsHistoryResponse {
  items: AhrefsDomainRatingHistoryEntry[] | AhrefsUrlRatingHistoryEntry[] | AhrefsRefdomainsHistoryEntry[] | AhrefsPagesHistoryEntry[]
  total: number
  limit: number
  offset: number
}

export interface AhrefsTopPagesResponse {
  items: AhrefsTopPage[]
  total: number
  limit: number
  offset: number
}

// Query keys factory for Ahrefs data
export const ahrefsKeys = {
  domainRatingHistory: (target: string, dateFrom: string, dateTo: string) =>
    ['ahrefs', 'domain-rating-history', target, dateFrom, dateTo] as const,
  urlRatingHistory: (target: string, dateFrom: string, dateTo: string) =>
    ['ahrefs', 'url-rating-history', target, dateFrom, dateTo] as const,
  refdomainsHistory: (target: string, dateFrom: string, dateTo: string) =>
    ['ahrefs', 'refdomains-history', target, dateFrom, dateTo] as const,
  pagesHistory: (target: string, dateFrom: string, dateTo: string, grouping?: string) =>
    ['ahrefs', 'pages-history', target, dateFrom, dateTo, grouping] as const,
  topPages: (target: string, date: string, limit?: number) =>
    ['ahrefs', 'top-pages', target, date, limit] as const,
}

// Domain Rating History
export function useAhrefsDomainRatingHistory(target: string, dateFrom: string, dateTo: string) {
  return useQuery({
    queryKey: ahrefsKeys.domainRatingHistory(target, dateFrom, dateTo),
    queryFn: async () => {
      const response = await ahrefsClient.get<AhrefsHistoryResponse>('/site-explorer/domain-rating-history', {
        params: {
          date_from: dateFrom,
          date_to: dateTo,
          target,
          history_grouping: 'daily',
          select: 'date,domain_rating',
        },
      })
      return response.data
    },
    enabled: !!target && !!dateFrom && !!dateTo,
    staleTime: 3600000, // 1 hour
  })
}

// URL Rating History
export function useAhrefsUrlRatingHistory(target: string, dateFrom: string, dateTo: string) {
  return useQuery({
    queryKey: ahrefsKeys.urlRatingHistory(target, dateFrom, dateTo),
    queryFn: async () => {
      const response = await ahrefsClient.get<AhrefsHistoryResponse>('/site-explorer/url-rating-history', {
        params: {
          date_from: dateFrom,
          date_to: dateTo,
          target,
          history_grouping: 'daily',
          select: 'date,url_rating',
        },
      })
      return response.data
    },
    enabled: !!target && !!dateFrom && !!dateTo,
    staleTime: 3600000,
  })
}

// Referring Domains History
export function useAhrefsRefdomainsHistory(target: string, dateFrom: string, dateTo: string) {
  return useQuery({
    queryKey: ahrefsKeys.refdomainsHistory(target, dateFrom, dateTo),
    queryFn: async () => {
      const response = await ahrefsClient.get<AhrefsHistoryResponse>('/site-explorer/refdomains-history', {
        params: {
          date_from: dateFrom,
          date_to: dateTo,
          target,
          history_grouping: 'daily',
          select: 'date,referring_domains',
        },
      })
      return response.data
    },
    enabled: !!target && !!dateFrom && !!dateTo,
    staleTime: 3600000,
  })
}

// Pages History (Traffic)
export function useAhrefsPagesHistory(target: string, dateFrom: string, dateTo: string) {
  return useQuery({
    queryKey: ahrefsPagesHistory(target, dateFrom, dateTo),
    queryFn: async () => {
      const response = await ahrefsClient.get<AhrefsHistoryResponse>('/site-explorer/pages-history', {
        params: {
          date_from: dateFrom,
          date_to: dateTo,
          target,
          history_grouping: 'daily',
          select: 'date,traffic',
        },
      })
      return response.data
    },
    enabled: !!target && !!dateFrom && !!dateTo,
    staleTime: 3600000,
  })
}

// Top Pages
export function useAhrefsTopPages(target: string, date: string = new Date().toISOString().split('T')[0], limit: number = 50) {
  return useQuery({
    queryKey: ahrefsKeys.topPages(target, date, limit),
    queryFn: async () => {
      const response = await ahrefsClient.get<AhrefsTopPagesResponse>('/site-explorer/top-pages', {
        params: {
          date,
          limit,
          order_by: 'sum_traffic:desc',
          target,
          select: [
            'url',
            'top_keyword_best_position_title',
            'top_keyword',
            'top_keyword_country',
            'page_type',
            'ur',
            'sum_traffic',
            'value',
            'referring_domains',
            'keywords',
            'top_keyword_volume',
            'top_keyword_best_position',
            'top_keyword_best_position_kind',
          ].join(','),
        },
      })
      return response.data
    },
    enabled: !!target && !!date,
    staleTime: 3600000,
  })
}

// Mutation to manually collect Ahrefs data for a domain
export function useCollectAhrefsData() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: async (domainId: number) => {
      // This will trigger our backend to fetch data from Ahrefs
      const response = await apiClient.post(`/domains/${domainId}/collect-ahrefs`)
      return response.data
    },
    onSuccess: (_, domainId) => {
      // Invalidate all relevant queries
      queryClient.invalidateQueries({ queryKey: ['domains'] })
    },
  })
}
