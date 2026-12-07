import { useHttpRequest } from '@/07-shared/lib/http-request'

type DeletePromotionResponse = {
  ok: true
}

async function deletePromotion(id: string) {
  const { delete: del } = useHttpRequest()
  return del<DeletePromotionResponse>(`/api/crm/promotions/${id}`, {}, { asJson: true })
}

export { deletePromotion, type DeletePromotionResponse }
