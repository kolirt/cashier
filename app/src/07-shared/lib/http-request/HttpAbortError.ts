type AbortStatus = 404

// Thrown for responses an ErrorBoundary should abort on silently (e.g. 404).
// TanStack Query is configured to rethrow only this error (throwOnError).
class HttpAbortError extends Error {
  readonly status: AbortStatus

  constructor(status: AbortStatus) {
    super(`HTTP abort ${status}`)
    this.name = 'HttpAbortError'
    this.status = status
  }
}

export { HttpAbortError, type AbortStatus }
