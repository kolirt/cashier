import { useHttpRequest } from '@/07-shared/lib/http-request'

type DeleteKitchenResponse = {
  ok: true
}

async function deleteKitchen(id: string) {
  const { delete: del } = useHttpRequest()
  return del<DeleteKitchenResponse>(`/api/crm/kitchens/${id}`, {}, { asJson: true })
}

export { deleteKitchen, type DeleteKitchenResponse }
