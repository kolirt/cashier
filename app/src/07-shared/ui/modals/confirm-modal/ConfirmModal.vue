<script lang="ts" setup>
import { ModalDescription, ModalTitle, useModalContext } from '@kolirt/vue-modal'

import { PrimaryButton } from '@/07-shared/ui/buttons'

import { ConfirmModalWrapper } from '../groups/confirm'
import type { ConfirmModalProps } from './interface'

defineOptions({ modalGroup: 'confirm' })

const props = withDefaults(defineProps<ConfirmModalProps>(), {
  title: 'Підтвердження',
  confirmText: 'Підтвердити',
  cancelText: 'Скасувати',
  variant: 'primary'
})

const { confirm, close } = useModalContext<boolean>()
</script>

<template>
  <ConfirmModalWrapper>
    <div class="flex flex-col gap-3 p-6">
      <!-- ModalTitle/ModalDescription satisfy the reka-ui Dialog a11y contract. -->
      <ModalTitle as="h2" class="text-lg font-semibold text-slate-900">{{ props.title }}</ModalTitle>

      <ModalDescription as="p" class="text-sm text-slate-600">{{ props.message }}</ModalDescription>

      <div class="flex justify-end gap-3 pt-3">
        <PrimaryButton variant="secondary" @click="close()">{{ props.cancelText }}</PrimaryButton>
        <PrimaryButton :variant="props.variant === 'danger' ? 'danger' : 'primary'" @click="confirm(true)">
          {{ props.confirmText }}
        </PrimaryButton>
      </div>
    </div>
  </ConfirmModalWrapper>
</template>
