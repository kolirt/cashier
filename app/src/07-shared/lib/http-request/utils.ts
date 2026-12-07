import { isRef, toValue } from 'vue'

// Recursively unwrap refs/getters so a payload built from reactive state serialises cleanly.
export function unrefs(input: any): any {
  if (isRef(input)) return unrefs(toValue(input))
  // Binary/opaque objects pass through untouched — spreading a File would
  // strip its (non-enumerable) contents and silently drop the upload.
  if (input instanceof File || input instanceof Blob || input instanceof Date) return input
  if (Array.isArray(input)) return input.map((item) => unrefs(item))
  if (input !== null && typeof input === 'object') {
    const result: Record<string, any> = {}
    for (const [key, value] of Object.entries(input as Record<string, any>)) {
      result[key] = unrefs(value)
    }
    return result
  }
  return input
}

// Drop undefined values; keep null (a meaningful "clear" for the API).
export function prepareParams(data: Record<string, any>): Record<string, any> {
  const result: Record<string, any> = {}
  for (const [key, value] of Object.entries(data)) {
    if (value === undefined) continue
    result[key] = value
  }
  return result
}

// Flatten a payload into FormData (Laravel-style bracket notation for nested/array values).
export function toFormData(data: Record<string, any>): FormData {
  const form = new FormData()

  const append = (key: string, value: any): void => {
    if (value === undefined || value === null) return
    if (value instanceof File || value instanceof Blob) {
      form.append(key, value)
      return
    }
    if (Array.isArray(value)) {
      value.forEach((item, index) => append(`${key}[${index}]`, item))
      return
    }
    if (typeof value === 'object') {
      Object.entries(value).forEach(([childKey, childValue]) => append(`${key}[${childKey}]`, childValue))
      return
    }
    if (typeof value === 'boolean') {
      form.append(key, value ? '1' : '0')
      return
    }
    form.append(key, String(value))
  }

  Object.entries(data).forEach(([key, value]) => append(key, value))
  return form
}
