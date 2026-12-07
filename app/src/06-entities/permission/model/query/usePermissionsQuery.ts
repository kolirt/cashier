import { useQuery } from '@/07-shared/lib/query'

import { getPermissions } from '../../api'
import { permissionKeys } from './keys'

// Static permissions reference (sections × actions + available scopes) — long staleTime.
function usePermissionsQuery() {
  return useQuery({
    queryKey: permissionKeys.catalog.queryKey,
    queryFn: getPermissions,
    select: (response) => response.result,
    meta: { requiresAuth: true },
    staleTime: 10 * 60 * 1000
  })
}

export { usePermissionsQuery }
