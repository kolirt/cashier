<script lang="ts" setup>
import { useForm } from '@kolirt/vue-validation-kit'
import { required } from '@kolirt/vue-validation-kit/rules'
import { computed } from 'vue'

import { useCreditBalanceAction, useDebitBalanceAction } from '@/06-entities/client'

import { Form, FormTextarea, FormTextField, PrimaryButton } from '@/07-shared/ui'
import { toCents } from '@/07-shared/utils'

import type { BalanceAdjustFormProps, BalanceAdjustResult } from '../interface'

const props = defineProps<BalanceAdjustFormProps>()

const emit = defineEmits<{ saved: [result: BalanceAdjustResult]; cancel: [] }>()

const creditBalance = useCreditBalanceAction()
const debitBalance = useDebitBalanceAction()

type BalanceAdjustFormPayload = {
  // Edited in hryvnias; converted to kopecks on submit.
  amount: number | string
  note: string | null
}

const form = useForm<BalanceAdjustFormPayload>(
  {
    amount: '',
    note: null
  },
  {
    amount: [required()]
  }
)

const isPending = computed(() => creditBalance.isPending.value || debitBalance.isPending.value)

const submitLabel = computed(() => (props.mode === 'credit' ? 'Нарахувати' : 'Списати'))

async function onSubmit() {
  try {
    await form.validate()
  } catch {
    return
  }

  const payload = {
    amount: toCents(form.payload.amount),
    note: (form.payload.note ?? '').trim() || null
  }

  try {
    const action = props.mode === 'credit' ? creditBalance : debitBalance
    const response = await action.mutateAsync({
      clientId: props.clientId,
      balanceTypeId: props.balanceTypeId,
      payload,
      form
    })
    emit('saved', { balance: response.result.balance })
  } catch {
    // Field errors are on the form; other errors (e.g. insufficient balance) surface via the toast handler.
  }
}
</script>

<template>
  <Form :form="form" @submit="onSubmit">
    <FormTextField
      v-model="form.payload.amount"
      name="amount"
      :label="`Сума, ₴`"
      type="number"
      min="0"
      step="0.01"
      placeholder="0,00"
      auto-focus
    />

    <FormTextarea v-model="form.payload.note" name="note" label="Примітка" placeholder="Причина коригування (необовʼязково)" />

    <template #footer>
      <div class="flex justify-end gap-2">
        <PrimaryButton variant="secondary" @click="emit('cancel')">Скасувати</PrimaryButton>
        <PrimaryButton type="submit" :variant="mode === 'debit' ? 'danger' : 'primary'" :loading="isPending">
          {{ submitLabel }}
        </PrimaryButton>
      </div>
    </template>
  </Form>
</template>
