import { type MaybeElementRef, useFocus } from '@vueuse/core'
import { watch } from 'vue'

export function autoFocus(ref: MaybeElementRef, maxAttempts = 10) {
  let attempts = 0
  const { focused } = useFocus(ref)

  const unwatch = watch(focused, (newVal) => {
    if (newVal) {
      clearInterval(intervalFocus)
      unwatch()
    }
  })

  const intervalFocus = setInterval(() => {
    if (attempts >= maxAttempts) {
      clearInterval(intervalFocus)
      unwatch()
      return
    }
    attempts++
    focused.value = true
  }, 100)
}
