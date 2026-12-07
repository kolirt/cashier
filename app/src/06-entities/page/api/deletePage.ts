import { useHttpRequest } from '@/07-shared/lib/http-request'

// Only custom pages are deletable — the server rejects system pages with a 400 (toast shows it).
type DeletePageResponse = {
  ok: true
}

async function deletePage(id: string) {
  const { delete: del } = useHttpRequest()
  return del<DeletePageResponse>(`/api/crm/pages/${id}`, {}, { asJson: true })
}

export { deletePage, type DeletePageResponse }
