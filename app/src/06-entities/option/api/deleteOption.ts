import { useHttpRequest } from '@/07-shared/lib/http-request'

type DeleteOptionResponse = {
  ok: true
}

async function deleteOption(id: string) {
  const { delete: del } = useHttpRequest()
  return del<DeleteOptionResponse>(`/api/crm/options/${id}`, {}, { asJson: true })
}

export { deleteOption, type DeleteOptionResponse }
