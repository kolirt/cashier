import { useHttpRequest } from '@/07-shared/lib/http-request'

type DeletePromocodeResponse = {
  ok: true
}

async function deletePromocode(id: string) {
  const { delete: del } = useHttpRequest()
  return del<DeletePromocodeResponse>(`/api/crm/promocodes/${id}`, {}, { asJson: true })
}

export { deletePromocode, type DeletePromocodeResponse }
