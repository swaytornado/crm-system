import axios, { type AxiosInstance, type AxiosError } from 'axios';
import { useAuthStore } from '@/stores/authStore';
import type { ApiResponse, PaginatedResponse } from '@/types/api';

const createApiClient = (): AxiosInstance => {
  const client = axios.create({
    baseURL: '/api',
    timeout: 30000,
    headers: {
      'Content-Type': 'application/json',
    },
  });

  client.interceptors.request.use((config) => {
    const token = localStorage.getItem('access_token');
    if (token) {
      config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
  });

  client.interceptors.response.use(
    (response) => response.data,
    async (error: AxiosError<ApiResponse>) => {
      const originalRequest = error.config as any;

      if (axios.isAxiosError(error) && error.response?.status === 401 && !originalRequest._retry) {
        originalRequest._retry = true;

        try {
          const refreshResponse = await axios.post('/api/auth/refresh');
          const { token } = refreshResponse.data;
          localStorage.setItem('access_token', token);
          originalRequest.headers.Authorization = `Bearer ${token}`;
          return axios(originalRequest);
        } catch (refreshError) {
          // Force logout
          useAuthStore.getState().logout();
          window.location.href = '/login';
          return Promise.reject(refreshError);
        }
      }

      if (error.response?.status === 403) {
        useAuthStore.getState().addNotification?.({
          type: 'error',
          message: 'You do not have permission to perform this action.',
          title: 'Access Denied',
        });
      }

      if (error.response?.status === 422) {
        const errors = error.response.data?.errors;
        if (errors) {
          const firstError = Object.values(errors)[0];
          useAuthStore.getState().addNotification?.({
            type: 'error',
            message: Array.isArray(firstError) ? firstError[0] : firstError,
            title: 'Validation Error',
          });
        }
      }

      if (error.response?.status && error.response.status >= 500) {
        useAuthStore.getState().addNotification?.({
          type: 'error',
          message: 'A server error occurred. Please try again later.',
          title: 'Server Error',
        });
      }

      if (!error.response) {
        useAuthStore.getState().addNotification?.({
          type: 'error',
          message: 'Network error. Please check your connection.',
          title: 'Network Error',
        });
      }

      return Promise.reject(error);
    }
  );

  return client;
};

export const apiClient = createApiClient();

export const authApi = {
  login: (email: string, password: string) =>
    apiClient.post<ApiResponse<{ token: string; user: any }>>('/auth/login', { email, password }),
  register: (data: { first_name: string; last_name: string; email: string; password: string; password_confirmation: string }) =>
    apiClient.post<ApiResponse<{ token: string; user: any }>>('/auth/register', data),
  logout: () => apiClient.post<ApiResponse<null>>('/auth/logout'),
  refresh: () => apiClient.post<ApiResponse<{ token: string }>>('/auth/refresh'),
  user: () => apiClient.get<ApiResponse<any>>('/auth/user'),
};

export const companiesApi = {
  fetch: (params?: { page?: number; per_page?: number; search?: string; status?: string }) =>
    apiClient.get<PaginatedResponse<any>>('/companies', { params }),
  fetchOne: (id: number) => apiClient.get<ApiResponse<any>>(`/companies/${id}`),
  create: (data: any) => apiClient.post<ApiResponse<any>>('/companies', data),
  update: (id: number, data: any) => apiClient.put<ApiResponse<any>>(`/companies/${id}`, data),
  delete: (id: number) => apiClient.delete<ApiResponse<null>>(`/companies/${id}`),
};

export const contactsApi = {
  fetch: (params?: { page?: number; per_page?: number; search?: string; company_id?: number }) =>
    apiClient.get<PaginatedResponse<any>>('/contacts', { params }),
  fetchOne: (id: number) => apiClient.get<ApiResponse<any>>(`/contacts/${id}`),
  create: (data: any) => apiClient.post<ApiResponse<any>>('/contacts', data),
  update: (id: number, data: any) => apiClient.put<ApiResponse<any>>(`/contacts/${id}`, data),
  delete: (id: number) => apiClient.delete<ApiResponse<null>>(`/contacts/${id}`),
  activities: (id: number) => apiClient.get<PaginatedResponse<any>>(`/contacts/${id}/activities`),
  deals: (id: number) => apiClient.get<PaginatedResponse<any>>(`/contacts/${id}/deals`),
};

export const dealsApi = {
  fetch: (params?: { page?: number; per_page?: number; status?: string; pipeline_id?: number }) =>
    apiClient.get<PaginatedResponse<any>>('/deals', { params }),
  fetchOne: (id: number) => apiClient.get<ApiResponse<any>>(`/deals/${id}`),
  create: (data: any) => apiClient.post<ApiResponse<any>>('/deals', data),
  update: (id: number, data: any) => apiClient.put<ApiResponse<any>>(`/deals/${id}`, data),
  delete: (id: number) => apiClient.delete<ApiResponse<null>>(`/deals/${id}`),
  changeStage: (id: number, stageId: number) =>
    apiClient.post<ApiResponse<any>>(`/deals/${id}/stage`, { stage_id: stageId }),
  stages: (pipelineId?: number) =>
    apiClient.get<ApiResponse<any>>(`/deals/stages${pipelineId ? `?pipeline_id=${pipelineId}` : ''}`),
};

export const pipelinesApi = {
  fetch: () => apiClient.get<ApiResponse<any[]>>('/pipelines'),
  fetchOne: (id: number) => apiClient.get<ApiResponse<any>>(`/pipelines/${id}`),
  create: (data: any) => apiClient.post<ApiResponse<any>>('/pipelines', data),
  update: (id: number, data: any) => apiClient.put<ApiResponse<any>>(`/pipelines/${id}`, data),
  delete: (id: number) => apiClient.delete<ApiResponse<null>>(`/pipelines/${id}`),
  stages: (pipelineId: number) => apiClient.get<ApiResponse<any[]>>(`/pipelines/${pipelineId}/stages`),
};

export const tasksApi = {
  fetch: (params?: { page?: number; per_page?: number; status?: string }) =>
    apiClient.get<PaginatedResponse<any>>('/tasks', { params }),
  fetchOne: (id: number) => apiClient.get<ApiResponse<any>>(`/tasks/${id}`),
  create: (data: any) => apiClient.post<ApiResponse<any>>('/tasks', data),
  update: (id: number, data: any) => apiClient.put<ApiResponse<any>>(`/tasks/${id}`, data),
  delete: (id: number) => apiClient.delete<ApiResponse<null>>(`/tasks/${id}`),
  complete: (id: number) => apiClient.put<ApiResponse<any>>(`/tasks/${id}/complete`),
};

export const reportsApi = {
  salesFunnel: (params?: { date_from?: string; date_to?: string; pipeline_id?: number }) =>
    apiClient.get<ApiResponse<any>>('/reports/sales-funnel', { params }),
  activityMetrics: (params?: { date_from?: string; date_to?: string; group_by?: string }) =>
    apiClient.get<ApiResponse<any>>('/reports/activity-metrics', { params }),
  revenueForecast: (params?: { date_from?: string; date_to?: string; pipeline_id?: number }) =>
    apiClient.get<ApiResponse<any>>('/reports/revenue-forecast', { params }),
};
