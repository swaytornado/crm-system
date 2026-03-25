// ============================================================
// FRONTEND — React 18 + TypeScript
// ============================================================

// src/shared/api/client.ts
import axios from 'axios'
import type { AxiosInstance } from 'axios'

export const apiClient: AxiosInstance = axios.create({
    baseURL: import.meta.env.VITE_API_URL + '/api/v1',
    withCredentials: true,   // Sanctum cookies
    headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
})

// Request interceptor — CSRF для Sanctum
apiClient.interceptors.request.use((config) => {
    const token = document.cookie
        .split('; ')
        .find(row => row.startsWith('XSRF-TOKEN='))
        ?.split('=')[1]

    if (token) {
        config.headers['X-XSRF-TOKEN'] = decodeURIComponent(token)
    }

    return config
})

// Response interceptor — 401 → logout
apiClient.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error.response?.status === 401) {
            useAuthStore.getState().logout()
            window.location.href = '/login'
        }
        return Promise.reject(error)
    }
)

// ============================================================

// src/app/store.ts — Zustand (только UI state)
import { create } from 'zustand'
import { devtools } from 'zustand/middleware'

interface UIState {
    // Sidebar
    sidebarOpen: boolean
    toggleSidebar: () => void

    // Modals
    modals: {
        createContact: boolean
        createDeal: boolean
        createActivity: boolean
    }
    openModal: (modal: keyof UIState['modals']) => void
    closeModal: (modal: keyof UIState['modals']) => void

    // Selected rows (для bulk actions)
    selectedContactIds: number[]
    toggleContactSelection: (id: number) => void
    clearContactSelection: () => void
}

export const useUIStore = create<UIState>()(
    devtools((set) => ({
        sidebarOpen: true,
        toggleSidebar: () => set((s) => ({ sidebarOpen: !s.sidebarOpen })),

        modals: {
            createContact: false,
            createDeal: false,
            createActivity: false,
        },
        openModal: (modal) => set((s) => ({
            modals: { ...s.modals, [modal]: true },
        })),
        closeModal: (modal) => set((s) => ({
            modals: { ...s.modals, [modal]: false },
        })),

        selectedContactIds: [],
        toggleContactSelection: (id) => set((s) => ({
            selectedContactIds: s.selectedContactIds.includes(id)
                ? s.selectedContactIds.filter(i => i !== id)
                : [...s.selectedContactIds, id],
        })),
        clearContactSelection: () => set({ selectedContactIds: [] }),
    }))
)

// Auth store (отдельно)
interface AuthState {
    user: User | null
    isAuthenticated: boolean
    setUser: (user: User) => void
    logout: () => void
}

export const useAuthStore = create<AuthState>()((set) => ({
    user: null,
    isAuthenticated: false,
    setUser: (user) => set({ user, isAuthenticated: true }),
    logout: () => set({ user: null, isAuthenticated: false }),
}))

// ============================================================

// src/features/contacts/api/useContacts.ts — React Query hooks
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query'
import { apiClient } from '@/shared/api/client'
import type { ContactFilters, ContactsResponse, Contact, CreateContactData } from '../types'

// Keys factory — централизованное управление cache keys
export const contactKeys = {
    all:    () => ['contacts'] as const,
    list:   (filters: ContactFilters) => [...contactKeys.all(), 'list', filters] as const,
    detail: (id: number) => [...contactKeys.all(), 'detail', id] as const,
}

export function useContacts(filters: ContactFilters) {
    return useQuery({
        queryKey: contactKeys.list(filters),
        queryFn:  async () => {
            const { data } = await apiClient.get<ContactsResponse>('/contacts', {
                params: filters,
            })
            return data
        },
        staleTime: 30_000,    // 30 сек кэш
        placeholderData: (prev) => prev,   // Не мигает при изменении фильтров
    })
}

export function useContact(id: number) {
    return useQuery({
        queryKey: contactKeys.detail(id),
        queryFn:  async () => {
            const { data } = await apiClient.get<{ data: Contact }>(`/contacts/${id}`)
            return data.data
        },
        enabled: !!id,
    })
}

export function useCreateContact() {
    const queryClient = useQueryClient()

    return useMutation({
        mutationFn: async (payload: CreateContactData) => {
            const { data } = await apiClient.post<{ data: Contact }>('/contacts', payload)
            return data.data
        },
        onSuccess: (contact) => {
            // Инвалидируем список
            queryClient.invalidateQueries({ queryKey: contactKeys.all() })

            // Сразу пишем в кэш детального вью
            queryClient.setQueryData(contactKeys.detail(contact.id), contact)
        },
    })
}

export function useUpdateContact(id: number) {
    const queryClient = useQueryClient()

    return useMutation({
        mutationFn: async (payload: Partial<CreateContactData>) => {
            const { data } = await apiClient.patch<{ data: Contact }>(`/contacts/${id}`, payload)
            return data.data
        },
        onMutate: async (payload) => {
            // Optimistic update
            await queryClient.cancelQueries({ queryKey: contactKeys.detail(id) })
            const prev = queryClient.getQueryData<Contact>(contactKeys.detail(id))
            queryClient.setQueryData(contactKeys.detail(id), { ...prev, ...payload })
            return { prev }
        },
        onError: (_err, _payload, ctx) => {
            queryClient.setQueryData(contactKeys.detail(id), ctx?.prev)
        },
        onSettled: () => {
            queryClient.invalidateQueries({ queryKey: contactKeys.detail(id) })
        },
    })
}

export function useDeleteContact() {
    const queryClient = useQueryClient()

    return useMutation({
        mutationFn: async (id: number) => {
            await apiClient.delete(`/contacts/${id}`)
            return id
        },
        onSuccess: (id) => {
            queryClient.removeQueries({ queryKey: contactKeys.detail(id) })
            queryClient.invalidateQueries({ queryKey: contactKeys.all() })
        },
    })
}

// ============================================================

// src/features/contacts/types.ts
export interface Contact {
    id:           number
    full_name:    string
    first_name:   string
    last_name:    string
    middle_name:  string | null
    email:        string | null
    phone:        string | null
    position:     string | null
    telegram:     string | null
    status: {
        value: 'lead' | 'active' | 'inactive' | 'blocked'
        label: string
        color: string
    }
    custom_fields: Record<string, unknown>
    tags:         string[]
    company:      Company | null
    assignee:     User | null
    created_at:   string
    updated_at:   string
    can: {
        update: boolean
        delete: boolean
    }
}

export interface ContactFilters {
    search?:      string
    status?:      string
    company_id?:  number
    assigned_to?: number
    tags?:        string[]
    sort_by?:     string
    sort_dir?:    'asc' | 'desc'
    page?:        number
    per_page?:    number
}

export interface ContactsResponse {
    data:  Contact[]
    meta: {
        current_page: number
        last_page:    number
        per_page:     number
        total:        number
    }
}

export type CreateContactData = Omit<Contact,
    'id' | 'full_name' | 'status' | 'created_at' | 'updated_at' | 'can' | 'company' | 'assignee'
> & {
    status?:     string
    company_id?: number
    assigned_to?: number
}

// ============================================================

// src/features/contacts/components/ContactList.tsx
import { useState } from 'react'
import { useContacts, useDeleteContact } from '../api/useContacts'
import { useUIStore } from '@/app/store'
import type { ContactFilters } from '../types'
import { ContactFiltersPanel } from './ContactFilters'
import { DataTable } from '@/shared/components/DataTable'
import { Badge } from '@/shared/components/ui/badge'
import { Button } from '@/shared/components/ui/button'
import { Avatar } from '@/shared/components/ui/avatar'
import { ConfirmDialog } from '@/shared/components/ConfirmDialog'

export function ContactList() {
    const [filters, setFilters] = useState<ContactFilters>({ per_page: 25 })
    const [deleteId, setDeleteId] = useState<number | null>(null)

    const { data, isLoading, isFetching } = useContacts(filters)
    const deleteContact = useDeleteContact()
    const openModal = useUIStore((s) => s.openModal)

    const columns = [
        {
            key: 'full_name',
            header: 'Контакт',
            render: (contact: Contact) => (
                <div className="flex items-center gap-3">
                    <Avatar name={contact.full_name} size="sm" />
                    <div>
                        <div className="font-medium">{contact.full_name}</div>
                        <div className="text-sm text-muted-foreground">{contact.email}</div>
                    </div>
                </div>
            ),
        },
        {
            key: 'status',
            header: 'Статус',
            render: (contact: Contact) => (
                <Badge variant={contact.status.color as any}>
                    {contact.status.label}
                </Badge>
            ),
        },
        {
            key: 'company',
            header: 'Компания',
            render: (contact: Contact) => contact.company?.name ?? '—',
        },
        {
            key: 'phone',
            header: 'Телефон',
        },
        {
            key: 'assignee',
            header: 'Ответственный',
            render: (contact: Contact) => contact.assignee?.name ?? '—',
        },
    ]

    return (
        <div className="space-y-4">
            <div className="flex items-center justify-between">
                <h1 className="text-2xl font-bold">Контакты</h1>
                <Button onClick={() => openModal('createContact')}>
                    + Добавить контакт
                </Button>
            </div>

            <ContactFiltersPanel
                filters={filters}
                onChange={setFilters}
            />

            <DataTable
                data={data?.data ?? []}
                columns={columns}
                isLoading={isLoading}
                isFetching={isFetching}
                pagination={data?.meta}
                onPageChange={(page) => setFilters(f => ({ ...f, page }))}
                onRowClick={(contact) => {
                    window.location.href = `/contacts/${contact.id}`
                }}
                actions={(contact) => [
                    {
                        label: 'Редактировать',
                        onClick: () => { /* open edit modal */ },
                        disabled: !contact.can.update,
                    },
                    {
                        label: 'Удалить',
                        onClick: () => setDeleteId(contact.id),
                        variant: 'destructive',
                        disabled: !contact.can.delete,
                    },
                ]}
            />

            <ConfirmDialog
                open={!!deleteId}
                onConfirm={() => {
                    deleteContact.mutate(deleteId!)
                    setDeleteId(null)
                }}
                onCancel={() => setDeleteId(null)}
                title="Удалить контакт?"
                description="Это действие нельзя отменить."
                loading={deleteContact.isPending}
            />
        </div>
    )
}

// ============================================================

// src/features/deals/components/KanbanBoard.tsx — воронка
import { DragDropContext, Droppable, Draggable } from '@hello-pangea/dnd'
import { useMoveDeal } from '../api/useDeals'
import type { Pipeline, Deal } from '../types'

interface KanbanBoardProps {
    pipeline: Pipeline
    deals: Record<number, Deal[]>   // stageId → deals
}

export function KanbanBoard({ pipeline, deals }: KanbanBoardProps) {
    const moveDeal = useMoveDeal()

    const onDragEnd = (result: DropResult) => {
        if (!result.destination) return

        const dealId  = Number(result.draggableId)
        const stageId = Number(result.destination.droppableId)

        moveDeal.mutate({ dealId, stageId })
    }

    return (
        <DragDropContext onDragEnd={onDragEnd}>
            <div className="flex gap-4 overflow-x-auto pb-4">
                {pipeline.stages.map((stage) => (
                    <div key={stage.id} className="flex-shrink-0 w-72">
                        <div
                            className="flex items-center gap-2 mb-3"
                            style={{ borderBottom: `3px solid ${stage.color}` }}
                        >
                            <span className="font-semibold">{stage.name}</span>
                            <span className="text-sm text-muted-foreground ml-auto">
                                {deals[stage.id]?.length ?? 0}
                            </span>
                        </div>

                        <Droppable droppableId={String(stage.id)}>
                            {(provided, snapshot) => (
                                <div
                                    ref={provided.innerRef}
                                    {...provided.droppableProps}
                                    className={cn(
                                        'min-h-20 space-y-2 rounded-lg p-1 transition-colors',
                                        snapshot.isDraggingOver && 'bg-muted'
                                    )}
                                >
                                    {(deals[stage.id] ?? []).map((deal, index) => (
                                        <Draggable
                                            key={deal.id}
                                            draggableId={String(deal.id)}
                                            index={index}
                                        >
                                            {(provided) => (
                                                <div
                                                    ref={provided.innerRef}
                                                    {...provided.draggableProps}
                                                    {...provided.dragHandleProps}
                                                    className="bg-card rounded-lg p-3 shadow-sm border cursor-grab"
                                                >
                                                    <div className="font-medium text-sm">
                                                        {deal.title}
                                                    </div>
                                                    {deal.amount > 0 && (
                                                        <div className="text-sm text-muted-foreground mt-1">
                                                            {new Intl.NumberFormat('ru-RU', {
                                                                style: 'currency',
                                                                currency: deal.currency,
                                                                maximumFractionDigits: 0,
                                                            }).format(deal.amount)}
                                                        </div>
                                                    )}
                                                    {deal.contact && (
                                                        <div className="text-xs text-muted-foreground mt-2">
                                                            {deal.contact.full_name}
                                                        </div>
                                                    )}
                                                </div>
                                            )}
                                        </Draggable>
                                    ))}
                                    {provided.placeholder}
                                </div>
                            )}
                        </Droppable>
                    </div>
                ))}
            </div>
        </DragDropContext>
    )
}
