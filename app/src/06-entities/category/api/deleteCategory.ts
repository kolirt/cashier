import { useHttpRequest } from '@/07-shared/lib/http-request'

type DeleteCategoryResponse = {
  ok: true
}

async function deleteCategory(id: string) {
  const { delete: del } = useHttpRequest()
  return del<DeleteCategoryResponse>(`/api/crm/categories/${id}`, {}, { asJson: true })
}

export { deleteCategory, type DeleteCategoryResponse }
