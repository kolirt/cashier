<script lang="ts" setup>
import { useForm } from '@kolirt/vue-validation-kit'
import { required } from '@kolirt/vue-validation-kit/rules'
import { computed } from 'vue'

import { useCashRegistersQuery } from '@/06-entities/cash-register'

import {
  type FiscalCondition,
  useCreateFiscalConditionAction,
  useUpdateFiscalConditionAction
} from '@/06-entities/fiscal-condition'

import { usePaymentMethodsQuery } from '@/06-entities/payment-method'

import { useActiveShop } from '@/06-entities/shop'

import { Checkbox, Form, FormTextField, PrimaryButton, Select } from '@/07-shared/ui'

import type { FiscalConditionFormProps } from '../interface'

const props = withDefaults(defineProps<FiscalConditionFormProps>(), {
  fiscalCondition: null
})

const emit = defineEmits<{ saved: [fiscalCondition: FiscalCondition] }>()

const isEdit = computed(() => Boolean(props.fiscalCondition))

const { activeShopId, activeShop, shops } = useActiveShop()

// The condition belongs to the shop it was created in — on edit that shop stays
// fixed regardless of which shop is currently active in the sidebar switcher.
const ownerShop = computed(() => {
  if (props.fiscalCondition) {
    return shops.value.find((shop) => shop.id === props.fiscalCondition!.shop_id) ?? null
  }
  return activeShop.value
})

const paymentMethodsQuery = usePaymentMethodsQuery(() => ({
  page: 1,
  perPage: 100,
  shop_id: ownerShop.value?.id ?? undefined
}))

function localName(record: { name: Record<string, string> }): string {
  const byDefault = ownerShop.value ? record.name[ownerShop.value.default_language] : undefined
  return byDefault ?? Object.values(record.name)[0] ?? '—'
}

// Payment methods can repeat the same `type` across regions of the same shop —
// the fiscal condition matches on the code only, so options are de-duplicated by type.
const paymentTypeOptions = computed(() => {
  const seen = new Map<string, string>()
  for (const method of paymentMethodsQuery.data.value?.items ?? []) {
    if (!seen.has(method.type)) seen.set(method.type, localName(method))
  }
  return Array.from(seen.entries()).map(([value, label]) => ({ value, label }))
})

const cashRegistersQuery = useCashRegistersQuery({ page: 1, perPage: 100 })
const cashRegisterOptions = computed(
  () => cashRegistersQuery.data.value?.items.map((register) => ({ value: register.id, label: register.name })) ?? []
)

const createFiscalCondition = useCreateFiscalConditionAction()
const updateFiscalCondition = useUpdateFiscalConditionAction()

type FiscalConditionFormPayload = {
  payment_type: string | null
  frontpad_status: string
  only_if_need_client: boolean
  cash_register_id: string | null
}

const form = useForm<FiscalConditionFormPayload>(
  {
    payment_type: props.fiscalCondition?.payment_type ?? null,
    frontpad_status: props.fiscalCondition?.frontpad_status ?? '',
    only_if_need_client: props.fiscalCondition?.only_if_need_client ?? false,
    cash_register_id: props.fiscalCondition?.cash_register_id ?? null
  },
  {
    payment_type: [required()],
    frontpad_status: [required()],
    cash_register_id: [required()]
  }
)

// `form.payload` types every field as nullable (validation-kit's AddNullToValues) — the
// Checkbox model expects a plain boolean, so this bridges the two.
const onlyIfNeedClient = computed({
  get: () => Boolean(form.payload.only_if_need_client),
  set: (value: boolean) => {
    form.payload.only_if_need_client = value
  }
})

const isPending = computed(() => createFiscalCondition.isPending.value || updateFiscalCondition.isPending.value)

async function onSubmit() {
  try {
    await form.validate()
  } catch {
    return
  }

  const shared = {
    payment_type: form.payload.payment_type ?? '',
    frontpad_status: (form.payload.frontpad_status ?? '').trim(),
    only_if_need_client: Boolean(form.payload.only_if_need_client),
    cash_register_id: form.payload.cash_register_id ?? ''
  }

  try {
    const response = props.fiscalCondition
      ? await updateFiscalCondition.mutateAsync({ id: props.fiscalCondition.id, payload: shared, form })
      : await createFiscalCondition.mutateAsync({
          payload: { ...shared, shop_id: activeShopId.value ?? '' },
          form
        })
    emit('saved', response.result)
  } catch {
    // Field errors are on the form; other errors surface via the toast handler.
  }
}
</script>

<template>
  <Form :form="form" @submit="onSubmit">
    <div v-if="isEdit" class="flex flex-col gap-1">
      <span class="text-sm font-medium text-slate-700">Магазин</span>
      <p class="text-sm text-slate-500">{{ ownerShop?.name ?? '—' }}</p>
    </div>

    <Select
      v-model="form.payload.payment_type"
      name="payment_type"
      label="Спосіб оплати"
      :options="paymentTypeOptions"
      placeholder="Оберіть спосіб оплати…"
    />

    <div class="flex flex-col gap-1.5">
      <FormTextField
        v-model="form.payload.frontpad_status"
        name="frontpad_status"
        label="Статус Frontpad"
        placeholder="Напр. 3"
      />
      <p class="text-xs text-slate-400">Числовий код статусу Frontpad, напр. 3.</p>
    </div>

    <Select
      v-model="form.payload.cash_register_id"
      name="cash_register_id"
      label="Каса"
      :options="cashRegisterOptions"
      placeholder="Оберіть касу…"
    />

    <div class="flex flex-col gap-1.5">
      <Checkbox v-model="onlyIfNeedClient">Пробивати лише коли клієнту потрібен чек</Checkbox>
    </div>

    <template #footer>
      <div class="flex justify-end">
        <PrimaryButton type="submit" :loading="isPending">
          {{ isEdit ? 'Зберегти зміни' : 'Створити умову' }}
        </PrimaryButton>
      </div>
    </template>
  </Form>
</template>
