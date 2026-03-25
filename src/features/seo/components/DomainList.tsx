import { useState } from 'react'
import { useDomains, useCreateDomain, useDeleteDomain, useCollectDomainMetrics, useCollectAllDomains, useDomainStats, useImportDomains, useClearDomains } from '../api/useDomains'
import type { DomainFilters, Domain } from '../types'
import { Button } from '@/components/ui/Button'
import { Input } from '@/components/ui/Input'
import { Badge } from '@/components/ui/Badge'
import { Card } from '@/components/ui/Card'
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/Dialog'
import { Label } from '@/components/ui/Label'

export function DomainList() {
  const [filters, setFilters] = useState<DomainFilters>({ per_page: 25, page: 1 })
  const [isCreateModalOpen, setIsCreateModalOpen] = useState(false)
  const [isImportModalOpen, setIsImportModalOpen] = useState(false)
  const [newDomain, setNewDomain] = useState({ name: '', status: 'active' as const })
  const [importText, setImportText] = useState('')
  const [importStatus, setImportStatus] = useState('dropped' as const)
  const [importMonitor, setImportMonitor] = useState(true)

  const { data, isLoading, refetch } = useDomains(filters)
  const { data: stats } = useDomainStats()
  const createDomain = useCreateDomain()
  const deleteDomain = useDeleteDomain()
  const collectMetrics = useCollectDomainMetrics()
  const collectAll = useCollectAllDomains()
  const importDomains = useImportDomains()
  const clearDomains = useClearDomains()

  const handleClearAll = () => {
    if (confirm('Удалить ВСЕ домены? Это действие необратимо!')) {
      clearDomains.mutate(importStatus, {
        onSuccess: () => {
          alert('Все домены удалены')
          refetch()
        },
      })
    }
  }

  const handleCreate = () => {
    createDomain.mutate(newDomain, {
      onSuccess: () => {
        setIsCreateModalOpen(false)
        setNewDomain({ name: '', status: 'active' })
        refetch()
      },
    })
  }

  const handleDelete = (id: number) => {
    if (confirm('Удалить домен?')) {
      deleteDomain.mutate(id, {
        onSuccess: () => refetch(),
      })
    }
  }

  const handleCollect = (id: number) => {
    collectMetrics.mutate(id, {
      onSuccess: () => alert('Сбор метрик запущен'),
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
        refetch()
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

  const renderDelta = (value: number | null | undefined, field?: string) => {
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

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold">SEO Мониторинг</h1>
          {stats && (
            <p className="text-sm text-gray-600 mt-1">
              Всего: {stats.total} | Активных: {stats.active} | На мониторинге: {stats.monitoring}
              {stats.expiring_soon > 0 && ` | <span className="text-red-600">Истекают: {stats.expiring_soon}</span>`}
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
            disabled={collectAll.isPending}
          >
            {collectAll.isPending ? 'Запущено...' : 'Собрать все метрики'}
          </Button>
          <Button
            variant="destructive"
            onClick={handleClearAll}
            disabled={clearDomains.isPending}
          >
            {clearDomains.isPending ? 'Удаление...' : '🗑 Очистить'}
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
                    onChange={(e) => setNewDomain({ ...newDomain, name: e.target.value })}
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
            value={filters.search || ''}
            onChange={(e) => setFilters({ ...filters, search: e.target.value || undefined, page: 1 })}
            className="max-w-xs"
          />
          <select
            className="border rounded px-3 py-2"
            value={filters.status || 'all'}
            onChange={(e) => setFilters({
              ...filters,
              status: e.target.value === 'all' ? undefined : e.target.value as any,
              page: 1,
            })}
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
      ) : data?.data && data.data.length > 0 ? (
        <Card className="overflow-hidden">
          <div className="overflow-x-auto">
            <table className="w-full min-w-[900px]">
              <thead className="bg-gray-50">
                <tr>
                  <th className="px-2 py-3 text-left text-sm font-medium text-gray-700">Домен</th>
                  <th className="px-2 py-3 text-left text-sm font-medium text-gray-700">Статус</th>
                  <th className="px-2 py-3 text-left text-sm font-medium text-gray-700">DR</th>
                  <th className="px-2 py-3 text-left text-sm font-medium text-gray-700">UR</th>
                  <th className="px-2 py-3 text-left text-sm font-medium text-gray-700">Трафик</th>
                  <th className="px-2 py-3 text-left text-sm font-medium text-gray-700">Ключи</th>
                  <th className="px-2 py-3 text-left text-sm font-medium text-gray-700">Покази</th>
                  <th className="px-2 py-3 text-left text-sm font-medium text-gray-700">Traffic Value</th>
                  <th className="px-2 py-3 text-left text-sm font-medium text-gray-700">Беклінки</th>
                  <th className="px-2 py-3 text-left text-sm font-medium text-gray-700">Реф. домени</th>
                  <th className="px-2 py-3 text-left text-sm font-medium text-gray-700">DoFollow</th>
                  <th className="px-2 py-3 text-left text-sm font-medium text-gray-700">NoFollow</th>
                  <th className="px-2 py-3 text-left text-sm font-medium text-gray-700">Good</th>
                  <th className="px-2 py-3 text-left text-sm font-medium text-gray-700">Toxic</th>
                  <th className="px-2 py-3 text-left text-sm font-medium text-gray-700">Ahrefs Rank</th>
                  <th className="px-2 py-3 text-left text-sm font-medium text-gray-700">Истекает</th>
                  <th className="px-2 py-3 text-left text-sm font-medium text-gray-700">Действия</th>
                </tr>
              </thead>
              <tbody>
                {data.data.map((domain) => {
                  const metric = domain.last_metric
                  return (
                  <tr key={domain.id} className="border-t hover:bg-gray-50">
                    <td className="px-2 py-3">
                      <div>
                        <div className="font-medium">{domain.name}</div>
                        {domain.ahrefs_last_error && (
                          <div className="text-xs text-red-600">{domain.ahrefs_last_error}</div>
                        )}
                      </div>
                    </td>
                    <td className="px-2 py-3">{renderStatusBadge(domain.status)}</td>
                    <td className="px-2 py-3">
                      {renderMetricWithDelta(metric?.dr, metric?.dr_delta)}
                    </td>
                    <td className="px-2 py-3">{metric?.ur ?? '-'}</td>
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
                )})}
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
      {data?.meta && data.meta.last_page > 1 && (
        <div className="flex items-center justify-center gap-2">
          <Button
            variant="outline"
            disabled={!data.meta.current_page || data.meta.current_page <= 1}
            onClick={() => setFilters({ ...filters, page: (data.meta.current_page || 1) - 1 })}
          >
            ←
          </Button>
          <span className="px-4">
            Страница {data.meta.current_page} из {data.meta.last_page}
          </span>
          <Button
            variant="outline"
            disabled={!data.meta.current_page || data.meta.current_page >= data.meta.last_page}
            onClick={() => setFilters({ ...filters, page: (data.meta.current_page || 0) + 1 })}
          >
            →
          </Button>
        </div>
      )}
    </div>
  )
}
