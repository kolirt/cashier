import { useHttpRequest } from '@/07-shared/lib/http-request'

type DeleteShopResponse = {
  ok: true
}

async function deleteShop(id: string) {
  const { delete: del } = useHttpRequest()
  return del<DeleteShopResponse>(`/api/crm/shops/${id}`, {}, { asJson: true })
}

export { deleteShop, type DeleteShopResponse }
