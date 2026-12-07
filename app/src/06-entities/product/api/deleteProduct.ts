import { useHttpRequest } from '@/07-shared/lib/http-request'

type DeleteProductResponse = {
  ok: true
}

async function deleteProduct(id: string) {
  const { delete: del } = useHttpRequest()
  return del<DeleteProductResponse>(`/api/crm/products/${id}`, {}, { asJson: true })
}

export { deleteProduct, type DeleteProductResponse }
