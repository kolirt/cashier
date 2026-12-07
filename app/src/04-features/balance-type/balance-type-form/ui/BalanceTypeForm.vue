<script lang="ts" setup>
import { type Rule, useForm } from '@kolirt/vue-validation-kit'
import { required } from '@kolirt/vue-validation-kit/rules'
import { computed, watch } from 'vue'

import { type BalanceType, useCreateBalanceTypeAction, useUpdateBalanceTypeAction } from '@/06-entities/balance-type'

import { type Region, useRegionsQuery } from '@/06-entities/region'

import { useActiveShop } from '@/06-entities/shop'

import { Checkbox, Form, FormTextField, PrimaryButton, Select, TranslatableInput } from '@/07-shared/ui'

import type { BalanceTypeFormProps } from '../interface'

const props = withDefaults(defineProps<BalanceTypeFormProps>(), {
  balanceType: null
})

const emit = defineEmits<{ saved: [balanceType: BalanceType] }>()

const isEdit = computed(() => Boolean(props.balanceType))

// The shop comes from the global context on create; on edit it is derived
// from the record's fixed region (region_id is immutable after creation).
const { activeShop, shops } = useActiveShop()

const regionsQuery = useRegionsQuery({ page: 1, perPage: 100 })
const regions = computed(() => regionsQuery.data.value?.items ?? [])

const createBalanceType = useCreateBalanceTypeAction()
const updateBalanceType = useUpdateBalanceTypeAction()

type BalanceTypeFormPayload = {
  region_id: string | null
  name: Record<string, string>
  code: string
  order_reward_percent: number | string
  withdraw_rate: number | string
  is_active: boolean
}

const form = useForm<BalanceTypeFormPayload>(
  {
    region_id: props.balanceType?.region_id ?? null,
    name: { ...(props.balanceType?.name ?? {}) },
    code: props.balanceType?.code ?? '',
    order_reward_percent: props.balanceType?.order_reward_percent ?? '',
    withdraw_rate: props.balanceType?.withdraw_rate ?? 1,
    is_active: props.balanceType?.is_active ?? false
  },
  isEdit.value
    ? {}
    : {
        region_id: [required()]
      }
)

const ownerShop = computed(() => {
  if (props.balanceType) {
    const region = regions.value.find((item) => item.id === props.balanceType!.region_id)
    return region ? (shops.value.find((shop) => shop.id === region.shop_id) ?? null) : null
  }
  return activeShop.value
})

const regionOptions = computed(() =>
  regions.value
    .filter((region) => region.shop_id === ownerShop.value?.id)
    .map((region) => ({ value: region.id, label: regionName(region) }))
)

const currentRegionName = computed(() => {
  const region = regions.value.find((item) => item.id === props.balanceType?.region_id)
  return region ? regionName(region) : '—'
})

function regionName(region: Region): string {
  const byDefault = ownerShop.value ? region.name[ownerShop.value.default_language] : undefined
  return byDefault ?? Object.values(region.name)[0] ?? '—'
}

// Switching the global shop context on create invalidates the chosen region.
watch(ownerShop, () => {
  if (!isEdit.value) form.payload.region_id = null
})

const languages = computed(() => {
  if (ownerShop.value) return ownerShop.value.languages
  if (props.balanceType) return Object.keys(props.balanceType.name)
  return []
})

watch(
  languages,
  (locales) => {
    for (const locale of locales) {
      if (!(locale in form.payload.name)) form.payload.name[locale] = null as unknown as string
    }

    const rules: Record<string, Rule[]> = isEdit.value ? {} : { region_id: [required()] }
    rules.code = [required()]
    rules.order_reward_percent = [required()]
    for (const locale of locales) rules[`name.${locale}`] = [required()]
    form.setRules(rules)
  },
  { immediate: true }
)

const isPending = computed(() => createBalanceType.isPending.value || updateBalanceType.isPending.value)

async function onSubmit() {
  try {
    await form.validate()
  } catch {
    return
  }

  const name: Record<string, string> = {}
  for (const locale of languages.value) name[locale] = form.payload.name[locale] ?? ''

  const shared = {
    name,
    code: (form.payload.code ?? '').trim(),
    order_reward_percent: Number(form.payload.order_reward_percent) || 0,
    withdraw_rate: Number(form.payload.withdraw_rate) || 1
  }

  try {
    const response = props.balanceType
      ? await updateBalanceType.mutateAsync({ id: props.balanceType.id, payload: shared, form })
      : await createBalanceType.mutateAsync({
          payload: {
            region_id: form.payload.region_id ?? '',
            is_active: form.payload.is_active ?? false,
            ...shared
          },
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
    <Select
      v-if="!isEdit"
      v-model="form.payload.region_id"
      name="region_id"
      label="Регіон"
      :options="regionOptions"
      placeholder="Оберіть регіон…"
    />
    <div v-else class="flex flex-col gap-1.5">
      <span class="text-sm font-medium text-slate-700">Регіон</span>
      <p class="rounded-lg border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-600">
        {{ currentRegionName }}
      </p>
    </div>

    <TranslatableInput
      v-if="languages.length"
      v-model="form.payload.name"
      name="name"
      label="Назва"
      :languages="languages"
      :default-language="ownerShop?.default_language ?? languages[0]"
      placeholder="Назва бонусної програми"
    />
    <p v-else class="text-sm text-slate-400">Оберіть магазин у сайдбарі, щоб заповнити назви мовами магазину.</p>

    <FormTextField v-model="form.payload.code" name="code" label="Код" placeholder="bonus-2026" class="font-mono" />

    <div class="flex flex-col gap-1.5">
      <FormTextField
        v-model="form.payload.order_reward_percent"
        name="order_reward_percent"
        label="Нарахування, %"
        type="number"
        min="0"
        max="100"
        step="1"
        placeholder="0"
      />
      <p class="text-xs text-slate-400">% від суми замовлення, що нараховується бонусами.</p>
    </div>

    <div class="flex flex-col gap-1.5">
      <FormTextField
        v-model="form.payload.withdraw_rate"
        name="withdraw_rate"
        label="Курс списання"
        type="number"
        min="1"
        step="1"
        placeholder="1"
      />
      <p class="text-xs text-slate-400">Курс списання бонусів під час оплати замовлення.</p>
    </div>

    <Checkbox
      v-if="isEdit"
      :model-value="form.payload.is_active ?? false"
      @update:model-value="(value) => (form.payload.is_active = value)"
    >
      Активна
    </Checkbox>

    <template #footer>
      <div class="flex justify-end">
        <PrimaryButton type="submit" :loading="isPending">
          {{ isEdit ? 'Зберегти зміни' : 'Створити програму' }}
        </PrimaryButton>
      </div>
    </template>
  </Form>
</template>
