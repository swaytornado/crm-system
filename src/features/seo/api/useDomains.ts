import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query'
import { apiClient } from '@/services/api-client'
import type { Domain, DomainFilters, DomainsResponse, CreateDomainData, DomainStatsResponse } from '../types'

// Query keys factory
export const domainKeys = {
  all: () => ['domains'] as const,
  list: (filters: DomainFilters) => [...domainKeys.all(), 'list', filters] as const,
  detail: (id: number) => [...domainKeys.all(), 'detail', id] as const,
  metrics: (id: number) => [...domainKeys.all(), 'metrics', id] as const,
  history: (id: number) => [...domainKeys.all(), 'history', id] as const,
  stats: () => [...domainKeys.all(), 'stats'] as const,
}

export function useDomains(filters: DomainFilters = {}) {
  return useQuery({
    queryKey: domainKeys.list(filters),
    queryFn: async () => {
      return await apiClient.get<DomainsResponse>('/domains', { params: filters })
    },
    staleTime: 60_000, // 1 minute
  })
}

export function useDomain(id: number) {
  return useQuery({
    queryKey: domainKeys.detail(id),
    queryFn: async () => {
      const response = await apiClient.get<{ data: Domain }>(`/domains/${id}`)
      return response.data
    },
    enabled: !!id,
  })
}

export function useDomainMetrics(id: number) {
  return useQuery({
    queryKey: domainKeys.metrics(id),
    queryFn: async () => {
      const response = await apiClient.get<{ data: DomainMetric }>(`/domains/${id}/metrics`)
      return response.data
    },
    enabled: !!id,
  })
}

export function useDomainHistory(id: number) {
  return useQuery({
    queryKey: domainKeys.history(id),
    queryFn: async () => {
      const response = await apiClient.get<{ data: DomainMetric[] }>(`/domains/${id}/history`)
      return response.data
    },
    enabled: !!id,
  })
}

export function useDomainStats() {
  return useQuery({
    queryKey: domainKeys.stats(),
    queryFn: async () => {
      const response = await apiClient.get<DomainStatsResponse>('/domains/stats')
      return response.data
    },
    staleTime: 300_000, // 5 minutes
  })
}

export function useCreateDomain() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: async (payload: CreateDomainData) => {
      const response = await apiClient.post<{ data: Domain }>('/domains', payload)
      return response.data
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: domainKeys.all() })
    },
  })
}

export function useUpdateDomain(id: number) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: async (payload: Partial<CreateDomainData>) => {
      const response = await apiClient.patch<{ data: Domain }>(`/domains/${id}`, payload)
      return response.data
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: domainKeys.all() })
      queryClient.invalidateQueries({ queryKey: domainKeys.detail(id) })
    },
  })
}

export function useDeleteDomain() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: async (id: number) => {
      await apiClient.delete(`/domains/${id}`)
      return id
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: domainKeys.all() })
    },
  })
}

export function useCollectDomainMetrics() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: async (id: number) => {
      await apiClient.post(`/domains/${id}/collect`)
    },
    onSuccess: () => {
      // Invalidate all domain-related queries after short delay
      setTimeout(() => {
        queryClient.invalidateQueries({ queryKey: domainKeys.all() })
        queryClient.invalidateQueries({ queryKey: domainKeys.stats() })
      }, 5000)
    },
  })
}

export function useCollectAllDomains() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: async (projectId?: number) => {
      await apiClient.post('/domains/collect-all', { project_id: projectId })
    },
    onSuccess: () => {
      // Invalidate all domains after short delay
      setTimeout(() => {
        queryClient.invalidateQueries({ queryKey: domainKeys.all() })
        queryClient.invalidateQueries({ queryKey: domainKeys.stats() })
      }, 5000)
    },
  })
}

export function useImportDomains() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: async (payload: { domains: string; status?: string; monitor_enabled?: boolean }) => {
      console.log('Import payload:', { domains: payload.domains, status: payload.status, monitor_enabled: payload.monitor_enabled })

      try {
        const response = await apiClient.post<{ created?: number; restored?: number; skipped?: number; errors?: Array<{ domain: string; error: string }> }>('/domains/import', {
          domains: payload.domains,
          status: payload.status,
          monitor_enabled: payload.monitor_enabled
        })
        console.log('Import response:', response)
        if (response.data.errors && response.data.errors.length > 0) {
          console.log('Import errors:', response.data.errors)
          // Log each error's domain and message
          response.data.errors.forEach((err) => {
            console.log(`Domain: ${err.domain}, Error: ${err.error}`)
          })
        }
        return response.data
      } catch (error: any) {
        console.log('Import request failed:', error)
        throw error
      }
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: domainKeys.all() })
      queryClient.invalidateQueries({ queryKey: domainKeys.stats() })
    },
  })
}

export function useClearDomains() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: async (status?: string) => {
      const params = status ? { status } : {}
      const response = await apiClient.post('/domains/clear', params)
      return response.data
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: domainKeys.all() })
      queryClient.invalidateQueries({ queryKey: domainKeys.stats() })
    },
  })
}
