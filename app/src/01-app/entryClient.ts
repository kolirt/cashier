import { createApp, initEcho, initHttpRequest } from './initial-plugins'

async function bootstrap() {
  const { app, router, queryClient } = createApp({ ssr: false })
  initHttpRequest(queryClient)
  initEcho()

  await router.isReady()
  app.mount('#app')
}

bootstrap()
