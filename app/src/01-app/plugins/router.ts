import type { Component } from 'vue'
import { type Router, createMemoryHistory, createRouter as createRouterMaster, createWebHistory } from 'vue-router'

import { GlobalMiddlewares, type Layouts, type Middleware, fallbackRoute, routes } from '@/02-pages'

declare module 'vue-router' {
  interface RouteMeta {
    layout: {
      type: Layouts
      component: null | Component
      isError404: boolean
    }
    middleware: Middleware[]
    ssr?: boolean
  }
}

interface CreateRouterOptions {
  ssr?: boolean
}

// One runner, ordered async chain: [...global, ...per-route].
function wireMiddlewares(router: Router): void {
  router.beforeEach(async (to, from, next) => {
    for (const middleware of [...GlobalMiddlewares, ...(to.meta.middleware ?? [])]) {
      const result = await middleware(to, from)
      if (typeof result === 'object') return next(result) // redirect (by name)
      if (result === false) return next(fallbackRoute) // shared fallback
    }
    return next()
  })
}

export function createRouter(options: CreateRouterOptions = {}) {
  const router = createRouterMaster({
    history: options.ssr ? createMemoryHistory() : createWebHistory(import.meta.env.BASE_URL),
    linkActiveClass: 'is-active',
    linkExactActiveClass: 'is-exact-active',
    routes
  })

  wireMiddlewares(router)

  return router
}
