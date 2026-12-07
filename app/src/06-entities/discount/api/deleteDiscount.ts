import { useHttpRequest } from '@/07-shared/lib/http-request'

type DeleteDiscountResponse = {
  ok: true
}

async function deleteDiscount(id: string) {
  const { delete: del } = useHttpRequest()
  return del<DeleteDiscountResponse>(`/api/crm/discounts/${id}`, {}, { asJson: true })
}

export { deleteDiscount, type DeleteDiscountResponse }
