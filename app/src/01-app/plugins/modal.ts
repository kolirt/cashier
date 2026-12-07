import { type DefineGroups, createModal as createModalMaster } from '@kolirt/vue-modal'

declare module '@kolirt/vue-modal' {
  // eslint-disable-next-line @typescript-eslint/no-empty-object-type -- module augmentation requires an empty interface
  interface ModalGroupRegistry extends DefineGroups<['default', 'confirm']> {}
}

export function createModal() {
  return createModalMaster({
    groups: {
      default: {
        enableInteractOutside: true
      },
      confirm: {
        enableInteractOutside: true
      }
    }
  })
}
