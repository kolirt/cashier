import { createApp as createVueApp } from 'vue'

import '@/07-shared/assets/styles/main.css'

import App from '../App.vue'
import { createModal, createRouter, createValidation, createVueQuery } from '../plugins'

interface CreateAppOptions {
  ssr?: boolean
}

// Composition root — builds the app and registers every plugin (SPA — ssr is always false).
function createApp(options: CreateAppOptions = {}) {
  const app = createVueApp(App)
  const ssr = options.ssr ?? false

  const router = createRouter({ ssr })
  const vueQuery = createVueQuery({ ssr })

  app.use(router)
  app.use(vueQuery)
  app.use(createValidation())
  app.use(createModal())

  return { app, router, queryClient: vueQuery.queryClient }
}

export { createApp, type CreateAppOptions }
