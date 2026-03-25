import { useMutation, useQueryClient } from '@tanstack/react-query'
import { apiClient } from '@/services/api-client'

// Mutation to collect comprehensive Ahrefs data for a domain
// This triggers backend to fetch from Ahrefs API v3 and store metrics + history
export function useCollectAhrefsData() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: async (domainId: number) => {
      const response = await apiClient.post<{ success: boolean; message: string }>(`/domains/${domainId}/collect-ahrefs`)
      return response.data
    },
    onSuccess: (_, domainId) => {
      // Invalidate domain list and detail queries to refetch fresh data
      queryClient.invalidateQueries({ queryKey: ['domains'] })
      queryClient.invalidateQueries({ queryKey: ['domains', 'detail', domainId] })
    },
  })
}

// Mutation to collect Ahrefs history only (DR, UR, refdomains, pages history)
export function useCollectAhrefsHistory() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: async (payload: { domain_id: number; date_from: string; date_to: string }) => {
      const response = await apiClient.post<{ success: boolean }>('/domains/collect-ahrefs-history', payload)
      return response.data
    },
    onSuccess: (_, { domain_id }) => {
      queryClient.invalidateQueries({ queryKey: ['domains'] })
      queryClient.invalidateQueries({ queryKey: ['domains', 'detail', domain_id] })
    },
  })
}

// Mutation to fetch and store top pages from Ahrefs
export function useCollectAhrefsTopPages() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: async (payload: { domain_id: number; date?: string; limit?: number }) => {
      const response = await apiClient.post<{ success: boolean }>('/domains/collect-ahrefs-top-pages', payload)
      return response.data
    },
    onSuccess: (_, { domain_id }) => {
      queryClient.invalidateQueries({ queryKey: ['domains'] })
    },
  })
}
