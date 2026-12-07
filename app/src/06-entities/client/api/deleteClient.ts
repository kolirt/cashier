import { useHttpRequest } from '@/07-shared/lib/http-request'

type DeleteClientResponse = {
  ok: true
}

async function deleteClient(id: string) {
  const { delete: del } = useHttpRequest()
  return del<DeleteClientResponse>(`/api/crm/clients/${id}`, {}, { asJson: true })
}

export { deleteClient, type DeleteClientResponse }
