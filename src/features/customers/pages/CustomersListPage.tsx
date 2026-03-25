import { Card } from '@/components/ui/Card'

export default function CustomersListPage() {
  return (
    <div className="space-y-6">
      <h1 className="text-2xl font-bold">Клиенты</h1>
      <Card className="p-8 text-center text-gray-500">
        Контакты в разработке...
      </Card>
    </div>
  )
}

export function CustomerDetailPage() {
  return (
    <div className="space-y-6">
      <h1 className="text-2xl font-bold">Детали контакта</h1>
      <Card className="p-8 text-center text-gray-500">
        В разработке...
      </Card>
    </div>
  )
}

export function CustomerCreatePage() {
  return (
    <div className="space-y-6">
      <h1 className="text-2xl font-bold">Новый контакт</h1>
      <Card className="p-8 text-center text-gray-500">
        В разработке...
      </Card>
    </div>
  )
}
