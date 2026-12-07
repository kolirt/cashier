import { reactiveComputed } from '@vueuse/core'
import { type MaybeRefOrGetter, toValue } from 'vue'

export function mergeDelegatedProps<T extends Record<string, unknown>, U extends Record<string, unknown>>(
  value1: MaybeRefOrGetter<T>,
  value2: MaybeRefOrGetter<U>
): T & U {
  return reactiveComputed(() => ({ ...toValue(value1), ...toValue(value2) })) as T & U
}
