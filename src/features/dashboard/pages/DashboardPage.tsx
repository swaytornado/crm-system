import { Card } from '@/components/ui/Card'
import { useDomainStats } from '@/features/seo/api/useDomains'

export default function DashboardPage() {
  const { data: stats, isLoading } = useDomainStats()

  return (
    <div className="space-y-6">
      <h1 className="text-2xl font-bold">Дашборд</h1>
      <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
        <Card className="p-6">
          <div className="text-sm text-gray-600">Всего доменов</div>
          <div className="text-3xl font-bold mt-2">{isLoading ? '...' : stats?.total ?? 0}</div>
        </Card>
        <Card className="p-6">
          <div className="text-sm text-gray-600">Активных</div>
          <div className="text-3xl font-bold mt-2 text-green-600">{isLoading ? '...' : stats?.active ?? 0}</div>
        </Card>
        <Card className="p-6">
          <div className="text-sm text-gray-600">На мониторинге</div>
          <div className="text-3xl font-bold mt-2 text-blue-600">{isLoading ? '...' : stats?.monitoring ?? 0}</div>
        </Card>
        <Card className="p-6">
          <div className="text-sm text-gray-600">Истекают</div>
          <div className="text-3xl font-bold mt-2 text-red-600">{isLoading ? '...' : stats?.expiring_soon ?? 0}</div>
        </Card>
      </div>
    </div>
  )
}
