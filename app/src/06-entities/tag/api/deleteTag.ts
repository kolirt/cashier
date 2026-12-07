import { useHttpRequest } from '@/07-shared/lib/http-request'

type DeleteTagResponse = {
  ok: true
}

async function deleteTag(id: string) {
  const { delete: del } = useHttpRequest()
  return del<DeleteTagResponse>(`/api/crm/tags/${id}`, {}, { asJson: true })
}

export { deleteTag, type DeleteTagResponse }
