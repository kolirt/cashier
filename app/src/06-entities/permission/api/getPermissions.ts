import { useHttpRequest } from '@/07-shared/lib/http-request'

type PermissionSection = {
  section: string
  actions: string[]
}

type GetPermissionsResponse = {
  ok: true
  result: {
    sections: PermissionSection[]
    scopes: string[]
  }
}

async function getPermissions() {
  const { get } = useHttpRequest()
  return get<GetPermissionsResponse>('/api/crm/permissions')
}

export { getPermissions, type GetPermissionsResponse, type PermissionSection }
