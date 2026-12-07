import { Layouts } from '../config'
import type { Middleware, Route } from '../types'

// Immutable (no in-place mutation); group middleware is PREPENDED (runs before page
// middleware — auth guards first).
export function group(
  meta: { prefix?: string; layout: Layouts; middleware?: Middleware[]; ssr?: boolean },
  routes: Route[]
): Route[] {
  return routes.map((route) => ({
    ...route,
    path: meta.prefix ? `/${meta.prefix}${route.path}` : route.path,
    meta: {
      ...route.meta,
      layout: { ...route.meta.layout, type: meta.layout },
      middleware: meta.middleware ? [...meta.middleware, ...route.meta.middleware] : route.meta.middleware,
      ssr: meta.ssr !== undefined && route.meta.ssr === undefined ? meta.ssr : route.meta.ssr
    }
  }))
}
