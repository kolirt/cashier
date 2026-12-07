import { reactivePick } from '@vueuse/core'
import type { PrimitiveProps } from 'reka-ui'

export function delegatePrimitiveProps(props: PrimitiveProps) {
  return reactivePick(props, 'as', 'asChild')
}
