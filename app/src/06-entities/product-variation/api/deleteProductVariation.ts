import { useHttpRequest } from '@/07-shared/lib/http-request'

type DeleteProductVariationResponse = {
  ok: true
}

async function deleteProductVariation(id: string) {
  const { delete: del } = useHttpRequest()
  return del<DeleteProductVariationResponse>(`/api/crm/product-variations/${id}`, {}, { asJson: true })
}

export { deleteProductVariation, type DeleteProductVariationResponse }
