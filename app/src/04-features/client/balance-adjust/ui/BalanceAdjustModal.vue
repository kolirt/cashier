<script lang="ts" setup>
import { ModalTitle, useModalContext } from '@kolirt/vue-modal'
import { computed } from 'vue'

import { DefaultModalWrapper } from '@/07-shared/ui/modals/groups/default'

import type { BalanceAdjustModalProps, BalanceAdjustResult } from '../interface'
import BalanceAdjustForm from './BalanceAdjustForm.vue'

defineOptions({ modalGroup: 'default' })

const props = defineProps<BalanceAdjustModalProps>()

const { confirm, close } = useModalContext<BalanceAdjustResult>()

const title = computed(() => (props.mode === 'credit' ? 'Нарахування бонусів' : 'Списання бонусів'))
</script>

<template>
  <DefaultModalWrapper class="max-w-md">
    <div class="flex flex-col gap-4">
      <div>
        <ModalTitle as="h2" class="text-lg font-semibold text-slate-900">{{ title }}</ModalTitle>
        <p class="mt-1 text-sm text-slate-500">Рахунок «{{ props.balanceName }}».</p>
      </div>

      <BalanceAdjustForm
        :client-id="props.clientId"
        :balance-type-id="props.balanceTypeId"
        :balance-name="props.balanceName"
        :mode="props.mode"
        @saved="(result) => confirm(result)"
        @cancel="close()"
      />
    </div>
  </DefaultModalWrapper>
</template>
