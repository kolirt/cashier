import type { RouteRecordRedirect } from 'vue-router'

import { RouteNames } from '@/07-shared/config'

// Redirect-by-name builder. Static target, or forward matched params for dynamic paths.
export function redirect(path: string, to: RouteNames, forwardParams = false): RouteRecordRedirect {
  return {
    path: `/${path}`,
    redirect: forwardParams ? (routeTo) => ({ name: to, params: routeTo.params }) : { name: to }
  }
}
