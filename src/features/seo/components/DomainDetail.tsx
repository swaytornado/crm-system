import { useParams } from 'react-router-dom'
import { useDomain, useDomainMetrics, useDomainHistory, useCollectDomainMetrics } from '../api/useDomains'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { Badge } from '@/components/ui/Badge'

export function DomainDetail() {
  const { id } = useParams<{ id: string }>()
  const domainId = parseInt(id || '0')

  const { data: domain, isLoading: domainLoading } = useDomain(domainId)
  const { data: metric, isLoading: metricLoading } = useDomainMetrics(domainId)
  const { data: history } = useDomainHistory(domainId)
  const collectMetrics = useCollectDomainMetrics(domainId)

  const handleCollect = () => {
    collectMetrics.mutate(undefined, {
      onSuccess: () => alert('Сбор метрик запущен'),
    })
  }

  if (domainLoading) {
    return <Card className="p-8 text-center"><p>Загрузка...</p></Card>
  }

  if (!domain) {
    return <Card className="p-8 text-center"><p>Домен не найден</p></Card>
  }

  const renderDelta = (value: number | null) => {
    if (value === null) return '-'
    if (value === 0) return <span className="text-gray-500">0</span>
    const color = value > 0 ? 'text-green-600' : 'text-red-600'
    const sign = value > 0 ? '+' : ''
    return <span className={color}>{sign}{value}</span>
  }

  const renderStatusBadge = (status: Domain['status']) => {
    const colorMap: Record<Domain['status']['value'], string> = {
      active: 'bg-green-100 text-green-800',
      dropped: 'bg-orange-100 text-orange-800',
      expired: 'bg-red-100 text-red-800',
      parked: 'bg-gray-100 text-gray-800',
    }

    return <Badge className={colorMap[status.value]}>{status.label}</Badge>
  }

  return (
    <div className="space-y-6">
      {/* Header */}
      <Card className="p-6">
        <div className="flex items-center justify-between">
          <div>
            <h1 className="text-2xl font-bold">{domain.name}</h1>
            <div className="flex items-center gap-4 mt-2">
              {renderStatusBadge(domain.status)}
              {domain.project && (
                <Badge className="bg-blue-100 text-blue-800">{domain.project.name}</Badge>
              )}
              {domain.tags && domain.tags.length > 0 && (
                <div className="flex gap-1">
                  {domain.tags.map((tag) => (
                    <Badge key={tag} variant="outline" className="text-xs">{tag}</Badge>
                  ))}
                </div>
              )}
            </div>
            {domain.ahrefs_last_error && (
              <p className="text-sm text-red-600 mt-2">⚠ {domain.ahrefs_last_error}</p>
            )}
          </div>
          <div className="flex gap-2">
            <Button
              variant="outline"
              onClick={handleCollect}
              disabled={!domain.monitor_enabled || collectMetrics.isPending}
            >
              {collectMetrics.isPending ? 'Сбор...' : '📊 Обновить метрики'}
            </Button>
          </div>
        </div>
      </Card>

      {/* Domain Info */}
      <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
        <Card className="p-4">
          <div className="text-sm text-gray-500">Возраст домена</div>
          <div className="text-xl font-semibold">{domain.age_days ?? '-'} дней</div>
          {domain.registered_at && (
            <div className="text-sm text-gray-600">Зарегистрирован: {domain.registered_at}</div>
          )}
        </Card>

        <Card className="p-4">
          <div className="text-sm text-gray-500">Истекает через</div>
          <div className={`text-xl font-semibold ${domain.is_expiring_soon ? 'text-red-600' : ''}`}>
            {domain.days_until_expiry ?? '-'} дн.
          </div>
          {domain.expires_at && (
            <div className="text-sm text-gray-600">{domain.expires_at}</div>
          )}
        </Card>

        <Card className="p-4">
          <div className="text-sm text-gray-500">Последняя проверка</div>
          <div className="text-xl font-semibold">
            {domain.ahrefs_checked_at ? new Date(domain.ahrefs_checked_at).toLocaleString('ru-RU') : '-'}
          </div>
        </Card>
      </div>

      {/* Metrics */}
      {metricLoading ? (
        <Card className="p-8 text-center"><p>Загрузка метрик...</p></Card>
      ) : metric ? (
        <Card className="p-6">
          <h2 className="text-lg font-semibold mb-4">Метрики Ahrefs</h2>

          <div className="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
            {/* DR */}
            <div className="bg-green-50 p-4 rounded-lg">
              <div className="text-sm text-gray-600">Domain Rating</div>
              <div className="text-2xl font-bold text-green-700">{metric.dr ?? '-'}</div>
              {metric.dr_delta !== null && (
                <div className="text-sm">{renderDelta(metric.dr_delta)}</div>
              )}
            </div>

            {/* UR */}
            <div className="bg-blue-50 p-4 rounded-lg">
              <div className="text-sm text-gray-600">URL Rating</div>
              <div className="text-2xl font-bold text-blue-700">{metric.ur ?? '-'}</div>
            </div>

            {/* Traffic */}
            <div className="bg-purple-50 p-4 rounded-lg">
              <div className="text-sm text-gray-600">Трафик</div>
              <div className="text-2xl font-bold text-purple-700">{metric.traffic ?? '-'}</div>
              {metric.traffic_delta !== null && (
                <div className="text-sm">{renderDelta(metric.traffic_delta)}</div>
              )}
            </div>

            {/* Backlinks */}
            <div className="bg-orange-50 p-4 rounded-lg">
              <div className="text-sm text-gray-600">Ссылки</div>
              <div className="text-2xl font-bold text-orange-700">{metric.backlinks_count ?? '-'}</div>
              {metric.backlinks_delta !== null && (
                <div className="text-sm">{renderDelta(metric.backlinks_delta)}</div>
              )}
            </div>
          </div>

          {/* More metrics */}
          <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div className="text-center p-3 border rounded">
              <div className="text-sm text-gray-500">Ключи</div>
              <div className="text-lg font-semibold">{metric.organic_keywords ?? '-'}</div>
            </div>
            <div className="text-center p-3 border rounded">
              <div className="text-sm text-gray-500">Топ-3</div>
              <div className="text-lg font-semibold">{metric.organic_keywords_top3 ?? '-'}</div>
            </div>
            <div className="text-center p-3 border rounded">
              <div className="text-sm text-gray-500">Домены-доноры</div>
              <div className="text-lg font-semibold">{metric.referring_domains ?? '-'}</div>
            </div>
            <div className="text-center p-3 border rounded">
              <div className="text-sm text-gray-500">Стоимость трафика</div>
              <div className="text-lg font-semibold">${metric.traffic_value ?? '-'}</div>
            </div>
          </div>

          {/* Links breakdown */}
          <div className="mt-6">
            <h3 className="font-medium mb-3">Ссылки</h3>
            <div className="grid grid-cols-4 gap-4">
              <div className="text-center p-3 bg-gray-50 rounded">
                <div className="text-sm text-gray-500">DoFollow</div>
                <div className="text-lg font-semibold">{metric.do_follow_links ?? '-'}</div>
              </div>
              <div className="text-center p-3 bg-gray-50 rounded">
                <div className="text-sm text-gray-500">NoFollow</div>
                <div className="text-lg font-semibold">{metric.no_follow_links ?? '-'}</div>
              </div>
              <div className="text-center p-3 bg-green-50 rounded">
                <div className="text-sm text-gray-500">Качественные</div>
                <div className="text-lg font-semibold text-green-700">{metric.good_links ?? '-'}</div>
              </div>
              <div className="text-center p-3 bg-red-50 rounded">
                <div className="text-sm text-gray-500">Токсичные</div>
                <div className="text-lg font-semibold text-red-700">{metric.toxic_links ?? '-'}</div>
              </div>
            </div>
          </div>
        </Card>
      ) : (
        <Card className="p-8 text-center">
          <p className="text-gray-500">Метрики не собраны</p>
          <Button onClick={handleCollect} className="mt-4" disabled={!domain.monitor_enabled}>
            Собрать метрики
          </Button>
        </Card>
      )}

      {/* History */}
      {history && history.length > 0 && (
        <Card className="p-6">
          <h2 className="text-lg font-semibold mb-4">История изменений</h2>
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="bg-gray-50">
                <tr>
                  <th className="px-3 py-2 text-left">Дата</th>
                  <th className="px-3 py-2 text-left">DR</th>
                  <th className="px-3 py-2 text-left">UR</th>
                  <th className="px-3 py-2 text-left">Трафик</th>
                  <th className="px-3 py-2 text-left">Ссылки</th>
                  <th className="px-3 py-2 text-left">Ключи</th>
                </tr>
              </thead>
              <tbody>
                {history.map((item) => (
                  <tr key={item.id} className="border-t">
                    <td className="px-3 py-2">{item.metric_date}</td>
                    <td className="px-3 py-2">{item.dr ?? '-'}</td>
                    <td className="px-3 py-2">{item.ur ?? '-'}</td>
                    <td className="px-3 py-2">{item.traffic ?? '-'}</td>
                    <td className="px-3 py-2">{item.backlinks_count ?? '-'}</td>
                    <td className="px-3 py-2">{item.organic_keywords ?? '-'}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </Card>
      )}
    </div>
  )
}
