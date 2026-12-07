import { useHttpRequest } from '@/07-shared/lib/http-request'

type DeleteUserResponse = {
  ok: true
}

async function deleteUser(id: string) {
  const { delete: del } = useHttpRequest()
  return del<DeleteUserResponse>(`/api/crm/users/${id}`, {}, { asJson: true })
}

export { deleteUser, type DeleteUserResponse }
