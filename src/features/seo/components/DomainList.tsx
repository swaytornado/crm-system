import {useState, useMemo} from 'react'
import {
  useDomains,
  useCreateDomain,
  useDeleteDomain,
  useCollectAllDomains,
  useDomainStats,
  useImportDomains,
  useClearDomains
} from '../api'
import { useCollectDomainMetrics } from '../api/useDomains'
import type {Domain, DomainStatus, CreateDomainData} from '../types'
import {Button} from '@/components/ui/Button'
import {Input} from '@/components/ui/Input'
import {Badge} from '@/components/ui/Badge'
import {Card} from '@/components/ui/Card'
import {Dialog, DialogContent, DialogHeader, DialogTitle, DialogTrigger} from '@/components/ui/Dialog'
import {Label} from '@/components/ui/Label'

export function DomainList() {
  // Состояние UI (фильтры, сортировка, пагинация) - НЕ идут в API
  const [uiFilters, setUiFilters] = useState<{
    search?: string
    status?: DomainStatus
    monitor_enabled?: boolean
    sort_by: string
    sort_dir: 'asc' | 'desc'
    page: number
    per_page: number
  }>({
    search: '',
    status: undefined,
    monitor_enabled: undefined,
    sort_by: 'created_at',
    sort_dir: 'desc',
    page: 1,
    per_page: 25,
  })

  const [isCreateModalOpen, setIsCreateModalOpen] = useState(false)
  const [isImportModalOpen, setIsImportModalOpen] = useState(false)
  const [newDomain, setNewDomain] = useState<Pick<CreateDomainData, 'name' | 'status'>>({
    name: '',
    status: 'active',
  })
  const [importText, setImportText] = useState('')
  const [importStatus, setImportStatus] = useState('dropped' as const)
  const [importMonitor, setImportMonitor] = useState(true)

  // Загружаем ВСЕ домены один раз (без пагинации/сортировки)
  const {data, isLoading, refetch} = useDomains({all: true})
  const {data: stats} = useDomainStats()
  const createDomain = useCreateDomain()
  const deleteDomain = useDeleteDomain()
  const collectDomainMetrics = useCollectDomainMetrics()
  const collectAll = useCollectAllDomains()
  const importDomains = useImportDomains()
  const clearDomains = useClearDomains()

  // Локальная обработка данных: фильтрация, сортировка, пагинация
  const processedData = useMemo(() => {
    const rawDomains = Array.isArray((data as any)?.data)
      ? (data as any).data
      : Array.isArray((data as any)?.data?.data)
        ? (data as any).data.data
        : []

    if (!rawDomains.length) return []

    let items = [...rawDomains]

    // Фильтрация по поиску
    if (uiFilters.search) {
      const searchLower = uiFilters.search.toLowerCase()
      items = items.filter(domain => domain.name.toLowerCase().includes(searchLower))
    }

    // Фильтрация по статусу
    if (uiFilters.status) {
      items = items.filter(domain => domain.status.value === uiFilters.status)
    }

    // Фильтрация по мониторингу
    if (uiFilters.monitor_enabled !== undefined) {
      items = items.filter(domain => domain.monitor_enabled === uiFilters.monitor_enabled)
    }

    // Сортировка
    if (uiFilters.sort_by) {
      items.sort((a, b) => {
        const dir = uiFilters.sort_dir === 'desc' ? -1 : 1

        // Поля домена
        if (uiFilters.sort_by === 'name') {
          return a.name.localeCompare(b.name) * dir
        }
        if (uiFilters.sort_by === 'days_until_expiry') {
          const aVal = a.days_until_expiry ?? (dir === 1 ? Infinity : -Infinity)
          const bVal = b.days_until_expiry ?? (dir === 1 ? Infinity : -Infinity)
          return (aVal - bVal) * dir
        }
        if (['created_at', 'updated_at', 'expires_at'].includes(uiFilters.sort_by)) {
          const aVal = new Date((a as any)[uiFilters.sort_by] || 0).getTime()
          const bVal = new Date((b as any)[uiFilters.sort_by] || 0).getTime()
          return (aVal - bVal) * dir
        }
        if (uiFilters.sort_by === 'monitor_enabled') {
          return (a.monitor_enabled === b.monitor_enabled)
            ? 0
            : (a.monitor_enabled ? -1 : 1) * dir
        }

        // Поля метрик
        const aMetric = a.last_metric
        const bMetric = b.last_metric

        const getMetricValue = (metric: any, field: string) => {
          if (!metric) return 0
          const val = metric[field as keyof typeof metric]
          return val === null || val === undefined ? 0 : Number(val)
        }

        const aVal = getMetricValue(aMetric, uiFilters.sort_by)
        const bVal = getMetricValue(bMetric, uiFilters.sort_by)

        return (aVal - bVal) * dir
      })
    }

    return items
  }, [data, uiFilters])

  const totalPages = useMemo(() => {
    const perPage = uiFilters.per_page || 25
    return Math.ceil(processedData.length / perPage)
  }, [processedData, uiFilters.per_page])

  const paginatedData = useMemo(() => {
    const page = uiFilters.page || 1
    const perPage = uiFilters.per_page || 25
    const start = (page - 1) * perPage
    const end = start + perPage
    return processedData.slice(start, end)
  }, [processedData, uiFilters.page, uiFilters.per_page])

  const handleClearAll = () => {
    if (confirm('Удалить ВСЕ домены? Это действие необратимо!')) {
      clearDomains.mutate(importStatus, {
        onSuccess: () => {
          alert('Все домены удалены')
          void refetch()
        },
      })
    }
  }

  const handleCreate = () => {
    createDomain.mutate(newDomain as CreateDomainData, {
      onSuccess: () => {
        setIsCreateModalOpen(false)
        setNewDomain({name: '', status: 'active'})
        void refetch()
      },
    })
  }

  const handleDelete = (id: number) => {
    if (confirm('Удалить домен?')) {
      deleteDomain.mutate(id, {
            onSuccess: () => void refetch(),
      })
    }
  }

  const handleCollect = (id: number) => {
    collectDomainMetrics.mutate(id, {
      onSuccess: () => alert('Сбор данных Ahrefs запущен'),
    })
  }

  const handleCollectAll = () => {
    collectAll.mutate(undefined, {
      onSuccess: () => alert('Сбор метрик для всех доменов запущен'),
    })
  }

  const handleImport = () => {
    importDomains.mutate({
      domains: importText,
      status: importStatus,
      monitor_enabled: importMonitor,
    }, {
      onSuccess: (data: any) => {
        console.log('Import success data:', data)
        if (data && (data.created !== undefined || data.restored !== undefined)) {
          let message = ''
          if (data.created) message += `Создано: ${data.created}\n`
          if (data.restored) message += `Відновлено: ${data.restored}\n`
          if (data.skipped) message += `Пропущено: ${data.skipped}\n`
          if (data.errors?.length > 0) message += `Ошибок: ${data.errors.length}`
          alert(message || 'Импорт завершён')
        } else {
          alert('Импорт завершён, но данные не получены. Проверьте консоль браузера.')
        }
        setIsImportModalOpen(false)
        setImportText('')
        void refetch()
      },
    })
  }

  const renderStatusBadge = (status: Domain['status']) => {
    const colorMap: Record<Domain['status']['value'], string> = {
      active: 'bg-green-100 text-green-800',
      dropped: 'bg-orange-100 text-orange-800',
      expired: 'bg-red-100 text-red-800',
      parked: 'bg-gray-100 text-gray-800',
    }

    return (
      <Badge className={colorMap[status.value]}>
        {status.label}
      </Badge>
    )
  }

  const statsData = (stats as any)?.data ?? stats

  const renderDelta = (value: number | null | undefined) => {
    if (value === null || value === undefined) return '-'
    if (value === 0) return <span className="text-gray-500">0</span>
    const color = value > 0 ? 'text-green-600' : 'text-red-600'
    const sign = value > 0 ? '+' : ''
    return <span className={color}>{sign}{value}</span>
  }

  const renderMetricWithDelta = (value: number | null | undefined, delta: number | null | undefined) => {
    return (
      <div>
        <span className="font-medium">{value ?? '-'}</span>
        {delta != null && delta !== 0 && (
          <div className="text-xs">{renderDelta(delta)}</div>
        )}
      </div>
    )
  }

  const handleSort = (column: string) => {
    setUiFilters(prev => ({
      ...prev,
      sort_by: column,
      sort_dir: prev.sort_by === column && prev.sort_dir === 'asc' ? 'desc' : 'asc',
      page: 1,
    }))
  }

  const SortIcon = ({column}: { column: string }) => {
    if (uiFilters.sort_by !== column) {
      return <span className="text-gray-400 ml-1">↕</span>
    }
    return (
      <span className="ml-1">
        {uiFilters.sort_dir === 'asc' ? '↑' : '↓'}
      </span>
    )
  }

  const handleSearch = (value: string) => {
    setUiFilters(prev => ({
      ...prev,
      search: value || undefined,
      page: 1,
    }))
  }

  const handleStatusChange = (value: string) => {
    setUiFilters(prev => ({
      ...prev,
      status: value === 'all' ? undefined : value as DomainStatus,
      page: 1,
    }))
  }

  const formatMetricDateLabel = (metricDate: string | null | undefined) => {
    if (!metricDate) return null

    const today = new Date().toISOString().slice(0, 10)

    if (metricDate === today) {
      return 'Метрики за сегодня'
    }

    return `Метрики за ${metricDate}`
  }

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold">SEO Мониторинг</h1>
          {stats && (
            <p className="text-sm text-gray-600 mt-1">
              Всего: {statsData?.total} | Активных: {statsData?.active} | На мониторинге: {statsData?.monitoring}
              {(statsData?.expiring_soon ?? 0) > 0 && (
                <>
                  {' | '}
                  <span className="text-red-600">
                    Истекают: {statsData?.expiring_soon}
                  </span>
                </>
              )}
            </p>
          )}
        </div>
        <div className="flex gap-2">
          <Button
            variant="outline"
            onClick={() => refetch()}
            disabled={isLoading}
          >
            Обновить
          </Button>
          <Button
            variant="outline"
            onClick={handleCollectAll}
            disabled={false}
          >
            Собрать все метрики
          </Button>
          <Button
            variant="destructive"
            onClick={handleClearAll}
            disabled={false}
          >
            🗑 Очистить
          </Button>
          <Dialog open={isImportModalOpen} onOpenChange={setIsImportModalOpen}>
            <DialogTrigger asChild>
              <Button variant="outline">📥 Импорт</Button>
            </DialogTrigger>
            <DialogContent className="max-w-lg">
              <DialogHeader>
                <DialogTitle>Импорт доменов</DialogTitle>
              </DialogHeader>
              <div className="space-y-4">
                <div>
                  <Label htmlFor="import-domains">Список доменов</Label>
                  <textarea
                    id="import-domains"
                    className="w-full min-h-[200px] p-3 border rounded-md text-sm"
                    placeholder="example.com&#10;example2.com&#10;example3.com"
                    value={importText}
                    onChange={(e) => setImportText(e.target.value)}
                  />
                  <p className="text-xs text-gray-500 mt-1">
                    Введите домены по одному на строку или через запятую
                  </p>
                </div>
                <div>
                  <Label htmlFor="import-status">Статус</Label>
                  <select
                    id="import-status"
                    className="w-full p-2 border rounded-md text-sm"
                    value={importStatus}
                    onChange={(e) => setImportStatus(e.target.value as any)}
                  >
                    <option value="dropped">Дропы</option>
                    <option value="active">Активные</option>
                    <option value="expired">Истёкшие</option>
                    <option value="parked">Припаркованные</option>
                  </select>
                </div>
                <div className="flex items-center gap-2">
                  <input
                    type="checkbox"
                    id="import-monitor"
                    checked={importMonitor}
                    onChange={(e) => setImportMonitor(e.target.checked)}
                    className="w-4 h-4"
                  />
                  <Label htmlFor="import-monitor" className="cursor-pointer">
                    Включить мониторинг (сбор метрик из Ahrefs)
                  </Label>
                </div>
                <div className="flex gap-2">
                  <Button
                    className="flex-1"
                    onClick={handleImport}
                    disabled={!importText.trim() || importDomains.isPending}
                  >
                    {importDomains.isPending ? 'Импорт...' : 'Импортировать'}
                  </Button>
                  <Button
                    variant="outline"
                    onClick={() => setIsImportModalOpen(false)}
                  >
                    Отмена
                  </Button>
                </div>
              </div>
            </DialogContent>
          </Dialog>
          <Dialog open={isCreateModalOpen} onOpenChange={setIsCreateModalOpen}>
            <DialogTrigger asChild>
              <Button>+ Добавить домен</Button>
            </DialogTrigger>
            <DialogContent>
              <DialogHeader>
                <DialogTitle>Добавить домен</DialogTitle>
              </DialogHeader>
              <div className="space-y-4">
                <div>
                  <Label htmlFor="domain-name">Домен</Label>
                  <Input
                    id="domain-name"
                    placeholder="example.com"
                    value={newDomain.name}
                    onChange={(e) => setNewDomain({...newDomain, name: e.target.value})}
                  />
                </div>
                <div className="flex gap-2">
                  <Button
                    className="flex-1"
                    onClick={handleCreate}
                    disabled={!newDomain.name || createDomain.isPending}
                  >
                    {createDomain.isPending ? 'Создание...' : 'Создать'}
                  </Button>
                  <Button
                    variant="outline"
                    onClick={() => setIsCreateModalOpen(false)}
                  >
                    Отмена
                  </Button>
                </div>
              </div>
            </DialogContent>
          </Dialog>
        </div>
      </div>

      {/* Filters */}
      <Card className="p-4">
        <div className="flex gap-4">
          <Input
            placeholder="Поиск по домену..."
            value={uiFilters.search || ''}
            onChange={(e) => handleSearch(e.target.value)}
            className="max-w-xs"
          />
          <select
            className="border rounded px-3 py-2"
            value={uiFilters.status || 'all'}
            onChange={(e) => handleStatusChange(e.target.value)}
          >
            <option value="all">Все статусы</option>
            <option value="active">Активные</option>
            <option value="dropped">Дропы</option>
            <option value="expired">Истёкшие</option>
            <option value="parked">Припаркованные</option>
          </select>
        </div>
      </Card>

      {/* Table */}
      {isLoading ? (
        <Card className="p-8 text-center">
          <p className="text-gray-500">Загрузка...</p>
        </Card>
      ) : paginatedData.length > 0 ? (
        <Card className="overflow-hidden">
          <div className="overflow-x-auto">
            <table className="w-full min-w-[900px]">
              <thead className="bg-gray-50">
              <tr>
                <th className="px-2 py-3 text-left text-sm font-medium text-gray-700 cursor-pointer hover:bg-gray-100"
                    onClick={() => handleSort('name')}>
                  Домен <SortIcon column="name"/>
                </th>
                <th className="px-2 py-3 text-left text-sm font-medium text-gray-700 cursor-pointer hover:bg-gray-100"
                    onClick={() => handleSort('status')}>
                  Статус <SortIcon column="status"/>
                </th>
                <th className="px-2 py-3 text-left text-sm font-medium text-gray-700 cursor-pointer hover:bg-gray-100"
                    onClick={() => handleSort('dr')}>
                  DR <SortIcon column="dr"/>
                </th>
                <th className="px-2 py-3 text-left text-sm font-medium text-gray-700 cursor-pointer hover:bg-gray-100"
                    onClick={() => handleSort('ur')}>
                  UR <SortIcon column="ur"/>
                </th>
                <th className="px-2 py-3 text-left text-sm font-medium text-gray-700 cursor-pointer hover:bg-gray-100"
                    onClick={() => handleSort('traffic')}>
                  Трафик <SortIcon column="traffic"/>
                </th>
                <th className="px-2 py-3 text-left text-sm font-medium text-gray-700 cursor-pointer hover:bg-gray-100"
                    onClick={() => handleSort('organic_keywords')}>
                  Ключи <SortIcon column="organic_keywords"/>
                </th>
                <th className="px-2 py-3 text-left text-sm font-medium text-gray-700 cursor-pointer hover:bg-gray-100"
                    onClick={() => handleSort('impressions')}>
                  Покази <SortIcon column="impressions"/>
                </th>
                <th className="px-2 py-3 text-left text-sm font-medium text-gray-700 cursor-pointer hover:bg-gray-100"
                    onClick={() => handleSort('traffic_value')}>
                  Traffic Value <SortIcon column="traffic_value"/>
                </th>
                <th className="px-2 py-3 text-left text-sm font-medium text-gray-700 cursor-pointer hover:bg-gray-100"
                    onClick={() => handleSort('backlinks_count')}>
                  Беклінки <SortIcon column="backlinks_count"/>
                </th>
                <th className="px-2 py-3 text-left text-sm font-medium text-gray-700 cursor-pointer hover:bg-gray-100"
                    onClick={() => handleSort('referring_domains')}>
                  Реф. домени <SortIcon column="referring_domains"/>
                </th>
                <th className="px-2 py-3 text-left text-sm font-medium text-gray-700 cursor-pointer hover:bg-gray-100"
                    onClick={() => handleSort('do_follow_links')}>
                  DoFollow <SortIcon column="do_follow_links"/>
                </th>
                <th className="px-2 py-3 text-left text-sm font-medium text-gray-700 cursor-pointer hover:bg-gray-100"
                    onClick={() => handleSort('no_follow_links')}>
                  NoFollow <SortIcon column="no_follow_links"/>
                </th>
                <th className="px-2 py-3 text-left text-sm font-medium text-gray-700 cursor-pointer hover:bg-gray-100"
                    onClick={() => handleSort('good_links')}>
                  Good <SortIcon column="good_links"/>
                </th>
                <th className="px-2 py-3 text-left text-sm font-medium text-gray-700 cursor-pointer hover:bg-gray-100"
                    onClick={() => handleSort('toxic_links')}>
                  Toxic <SortIcon column="toxic_links"/>
                </th>
                <th className="px-2 py-3 text-left text-sm font-medium text-gray-700 cursor-pointer hover:bg-gray-100"
                    onClick={() => handleSort('ahrefs_rank')}>
                  Ahrefs Rank <SortIcon column="ahrefs_rank"/>
                </th>
                <th className="px-2 py-3 text-left text-sm font-medium text-gray-700 cursor-pointer hover:bg-gray-100"
                    onClick={() => handleSort('days_until_expiry')}>
                  Истекает <SortIcon column="days_until_expiry"/>
                </th>
                <th className="px-2 py-3 text-left text-sm font-medium text-gray-700">Действия</th>
              </tr>
              </thead>
              <tbody>
              {paginatedData.map((domain) => {
                const metric = domain.last_metric
                return (
                  <tr key={domain.id} className="border-t hover:bg-gray-50">
                    <td className="px-2 py-3">
                      <div>
                        <div className="font-medium">{domain.name}</div>
                        {domain.last_metric_date && (
                          <div className="text-xs text-amber-700">
                            {formatMetricDateLabel(domain.last_metric_date)}
                          </div>
                        )}
                        {domain.ahrefs_last_error && (
                          <div className="text-xs text-red-600">{domain.ahrefs_last_error}</div>
                        )}
                      </div>
                    </td>

                    <td className="px-2 py-3">{renderStatusBadge(domain.status)}</td>

                    <td className="px-2 py-3">
                      {renderMetricWithDelta(metric?.dr, metric?.dr_delta)}
                    </td>

                    <td className="px-2 py-3">
                      {renderMetricWithDelta(metric?.ur, metric?.ur_delta)}
                    </td>

                    <td className="px-2 py-3">
                      {renderMetricWithDelta(metric?.traffic, metric?.traffic_delta)}
                    </td>

                    <td className="px-2 py-3">
                      {renderMetricWithDelta(metric?.organic_keywords, metric?.organic_keywords_delta)}
                    </td>

                    <td className="px-2 py-3">
                      {renderMetricWithDelta(metric?.impressions, metric?.impressions_delta)}
                    </td>

                    <td className="px-2 py-3">
                      {renderMetricWithDelta(metric?.traffic_value, metric?.traffic_value_delta)}
                    </td>

                    <td className="px-2 py-3">{metric?.backlinks_count ?? '-'}</td>
                    <td className="px-2 py-3">{metric?.referring_domains ?? '-'}</td>

                    <td className="px-2 py-3">
                      {renderMetricWithDelta(metric?.do_follow_links, metric?.do_follow_links_delta)}
                    </td>

                    <td className="px-2 py-3">
                      {renderMetricWithDelta(metric?.no_follow_links, metric?.no_follow_links_delta)}
                    </td>

                    <td className="px-2 py-3">
                      {renderMetricWithDelta(metric?.good_links, metric?.good_links_delta)}
                    </td>

                    <td className="px-2 py-3">
                      {renderMetricWithDelta(metric?.toxic_links, metric?.toxic_links_delta)}
                    </td>

                    <td className="px-2 py-3">
                      {renderMetricWithDelta(metric?.ahrefs_rank, metric?.ahrefs_rank_delta)}
                    </td>

                    <td className="px-2 py-3">
                      {domain.expires_at ? (
                        <span className={domain.is_expiring_soon ? 'text-red-600 font-medium' : ''}>
                                                {domain.days_until_expiry} дн.
                                            </span>
                      ) : '-'}
                    </td>

                    <td className="px-2 py-3">
                      <div className="flex gap-2">
                        <Button
                          size="sm"
                          variant="outline"
                          onClick={() => handleCollect(domain.id)}
                          disabled={!domain.monitor_enabled}
                        >
                          {domain.monitor_enabled ? '📊' : '⏸'}
                        </Button>
                        <Button
                          size="sm"
                          variant="destructive"
                          onClick={() => handleDelete(domain.id)}
                        >
                          Удалить
                        </Button>
                      </div>
                    </td>
                  </tr>
                )
              })}
              </tbody>
            </table>
          </div>
        </Card>
      ) : (
        <Card className="p-8 text-center">
          <p className="text-gray-500">Нет доменов для отображения</p>
        </Card>
      )}

      {/* Pagination */}
      {totalPages > 1 && (
        <div className="flex items-center justify-center gap-2">
          <Button
            variant="outline"
            disabled={uiFilters.page <= 1}
            onClick={() => setUiFilters(prev => ({...prev, page: prev.page - 1}))}
          >
            ←
          </Button>
          <span className="px-4">
            Страница {uiFilters.page} из {totalPages}
          </span>
          <Button
            variant="outline"
            disabled={uiFilters.page >= totalPages}
            onClick={() => setUiFilters(prev => ({...prev, page: prev.page + 1}))}
          >
            →
          </Button>
        </div>
      )}
    </div>
  )
}
