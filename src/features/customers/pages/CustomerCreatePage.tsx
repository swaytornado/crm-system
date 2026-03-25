import { useNavigate } from 'react-router-dom'
import { Button } from '@/components/ui/Button'

export default function CustomerCreatePage() {
  const navigate = useNavigate()

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <h1 className="text-2xl font-bold">Новый клиент</h1>
        <Button variant="outline" onClick={() => navigate('/customers')}>
          ← Назад
        </Button>
      </div>
      <div className="p-6 border rounded bg-white">
        <p className="text-gray-600">Форма создания клиента в разработке...</p>
      </div>
    </div>
  )
}
