import { request } from './request'
import type { Method, NotificationType, Options } from './types'

type NotificationHandler = (type: NotificationType, message: string | string[]) => void
type UnauthorizedHandler = () => void

let notificationHandler: NotificationHandler | undefined
let unauthorizedHandler: UnauthorizedHandler | undefined

function setNotificationHandler(handler: NotificationHandler): void {
  notificationHandler = handler
}

function setUnauthorizedHandler(handler: UnauthorizedHandler): void {
  unauthorizedHandler = handler
}

function getUnauthorizedHandler(): UnauthorizedHandler | undefined {
  return unauthorizedHandler
}

function withDefaults(options?: Options): Options {
  return {
    onNotification: notificationHandler,
    ...options
  }
}

function call<T>(method: Method, url: string, data?: Record<string, any>, options?: Options): Promise<T> {
  return request<T>(method, url, data, withDefaults(options))
}

// Plain function (the `use` prefix is a naming convention, not a Vue composable).
function useHttpRequest() {
  return {
    request,
    get: <T = unknown>(url: string, data?: Record<string, any>, options?: Options) => call<T>('get', url, data, options),
    post: <T = unknown>(url: string, data?: Record<string, any>, options?: Options) =>
      call<T>('post', url, data, options),
    put: <T = unknown>(url: string, data?: Record<string, any>, options?: Options) => call<T>('put', url, data, options),
    patch: <T = unknown>(url: string, data?: Record<string, any>, options?: Options) =>
      call<T>('patch', url, data, options),
    delete: <T = unknown>(url: string, data?: Record<string, any>, options?: Options) =>
      call<T>('delete', url, data, options),
    head: <T = unknown>(url: string, data?: Record<string, any>, options?: Options) =>
      call<T>('head', url, data, options),
    options: <T = unknown>(url: string, data?: Record<string, any>, options?: Options) =>
      call<T>('options', url, data, options)
  }
}

export {
  useHttpRequest,
  setNotificationHandler,
  setUnauthorizedHandler,
  getUnauthorizedHandler,
  type NotificationHandler,
  type UnauthorizedHandler
}
