import { useHttpRequest } from '@/07-shared/lib/http-request'

type LogoutResponse = {
  ok: true
}

async function logout() {
  const { post } = useHttpRequest()
  return post<LogoutResponse>('/api/crm/auth/logout', {}, { asJson: true })
}

export { logout, type LogoutResponse }
