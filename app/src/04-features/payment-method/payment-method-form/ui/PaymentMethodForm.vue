<script lang="ts" setup>
import { type Rule, useForm } from '@kolirt/vue-validation-kit'
import { required } from '@kolirt/vue-validation-kit/rules'
import { computed, watch } from 'vue'

import {
  type PaymentMethod,
  type PaymentMethodType,
  useCreatePaymentMethodAction,
  useUpdatePaymentMethodAction
} from '@/06-entities/payment-method'

import { type Region, useRegionsQuery } from '@/06-entities/region'

import { useActiveShop } from '@/06-entities/shop'

import { Form, FormTextField, PrimaryButton, Select, TranslatableInput } from '@/07-shared/ui'

import type { PaymentMethodFormProps } from '../interface'

const TYPE_OPTIONS = [
  { value: 'cash', label: 'Готівка' },
  { value: 'card_on_site', label: 'Карта на сайті' },
  { value: 'wayforpay', label: 'Wayforpay' }
]

const props = withDefaults(defineProps<PaymentMethodFormProps>(), {
  paymentMethod: null
})

const emit = defineEmits<{ saved: [paymentMethod: PaymentMethod] }>()

const isEdit = computed(() => Boolean(props.paymentMethod))

// The shop comes from the global context on create; on edit it is derived
// from the record's (fixed) region once regions load.
const { activeShop, shops } = useActiveShop()

const createPaymentMethod = useCreatePaymentMethodAction()
const updatePaymentMethod = useUpdatePaymentMethodAction()

type PaymentMethodFormPayload = {
  region_id: string | null
  type: PaymentMethodType
  checkbox_payment_type: string
  sort_order: number
  name: Record<string, string>
  // Nested to match the backend field paths so server 422 errors map onto the fields.
  wayforpay_config: {
    merchant_account: string
    merchant_secret: string
  }
}

// The merchant secret is write-only; the backend never returns it. `is_configured` tells us
// a secret already exists — but the backend REQUIRES the secret again on every wayforpay save
// (validation rule `required_if:type,wayforpay`), so it must be re-entered to save changes.
const isConfigured = computed(() => Boolean(props.paymentMethod?.wayforpay_config?.is_configured))

const form = useForm<PaymentMethodFormPayload>(
  {
    region_id: props.paymentMethod?.region_id ?? null,
    type: props.paymentMethod?.type ?? 'cash',
    checkbox_payment_type: props.paymentMethod?.checkbox_payment_type ?? '',
    sort_order: props.paymentMethod?.sort_order ?? 0,
    name: { ...(props.paymentMethod?.name ?? {}) },
    wayforpay_config: {
      merchant_account: props.paymentMethod?.wayforpay_config?.merchant_account ?? '',
      merchant_secret: ''
    }
  },
  {
    region_id: [required()],
    checkbox_payment_type: [required()]
  }
)

const isWayforpay = computed(() => form.payload.type === 'wayforpay')

const allRegionsQuery = useRegionsQuery({ page: 1, perPage: 100 })
const allRegions = computed(() => allRegionsQuery.data.value?.items ?? [])

const ownerShop = computed(() => {
  if (props.paymentMethod) {
    const region = allRegions.value.find((item) => item.id === props.paymentMethod!.region_id)
    return region ? (shops.value.find((shop) => shop.id === region.shop_id) ?? null) : null
  }
  return activeShop.value
})

const regionOptions = computed(() =>
  allRegions.value
    .filter((region) => region.shop_id === ownerShop.value?.id)
    .map((region) => ({ value: region.id, label: regionName(region) }))
)

// Switching the global shop context on create invalidates the chosen region.
watch(ownerShop, () => {
  if (!isEdit.value) form.payload.region_id = null
})

// Locales come from the owning shop; before it resolves in edit mode, fall back to the
// record's own name keys so the fields render immediately.
const languages = computed(() => {
  if (ownerShop.value) return ownerShop.value.languages
  if (props.paymentMethod) return Object.keys(props.paymentMethod.name)
  return []
})

// Rules react to both the language set and the selected type (wayforpay adds two fields).
watch(
  [languages, () => form.payload.type],
  () => {
    for (const locale of languages.value) {
      if (!(locale in form.payload.name)) form.payload.name[locale] = null as unknown as string
    }

    const rules: Record<string, Rule[]> = {
      region_id: [required()],
      checkbox_payment_type: [required()]
    }
    for (const locale of languages.value) rules[`name.${locale}`] = [required()]
    if (isWayforpay.value) {
      rules['wayforpay_config.merchant_account'] = [required()]
      // Секрет обов'язковий лише поки не сконфігуровано: при редагуванні
      // порожнє поле означає «не змінювати» (бекенд зберігає наявний).
      if (!isConfigured.value) rules['wayforpay_config.merchant_secret'] = [required()]
    }
    form.setRules(rules)
  },
  { immediate: true }
)

function regionName(region: Region): string {
  const shop = shops.value.find((item) => item.id === region.shop_id)
  const byDefault = shop ? region.name[shop.default_language] : undefined
  return byDefault ?? Object.values(region.name)[0] ?? '—'
}

const isPending = computed(() => createPaymentMethod.isPending.value || updatePaymentMethod.isPending.value)

async function onSubmit() {
  try {
    await form.validate()
  } catch {
    return
  }

  const name: Record<string, string> = {}
  for (const locale of languages.value) name[locale] = form.payload.name[locale] ?? ''

  const sortOrder = Number(form.payload.sort_order ?? 0) || 0

  const merchantSecret = (form.payload.wayforpay_config?.merchant_secret ?? '').trim()

  const wayforpayConfig = isWayforpay.value
    ? {
        merchant_account: (form.payload.wayforpay_config?.merchant_account ?? '').trim(),
        // Порожній секрет при сконфігурованому методі не надсилаємо —
        // бекенд зберігає наявний.
        ...(merchantSecret !== '' ? { merchant_secret: merchantSecret } : {})
      }
    : null

  const shared = {
    name,
    type: form.payload.type ?? 'cash',
    checkbox_payment_type: (form.payload.checkbox_payment_type ?? '').trim(),
    wayforpay_config: wayforpayConfig,
    sort_order: sortOrder
  }

  try {
    const response = props.paymentMethod
      ? await updatePaymentMethod.mutateAsync({ id: props.paymentMethod.id, payload: shared, form })
      : await createPaymentMethod.mutateAsync({
          payload: { region_id: form.payload.region_id ?? '', ...shared },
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
      v-model="form.payload.region_id"
      name="region_id"
      label="Регіон"
      :options="regionOptions"
      :disabled="isEdit"
      placeholder="Оберіть регіон…"
    />

    <TranslatableInput
      v-if="languages.length"
      v-model="form.payload.name"
      name="name"
      label="Назва"
      :languages="languages"
      :default-language="ownerShop?.default_language ?? languages[0]"
      placeholder="Назва способу оплати"
    />
    <p v-else class="text-sm text-slate-400">Оберіть магазин у сайдбарі, щоб заповнити назви мовами магазину.</p>

    <Select v-model="form.payload.type" name="type" label="Тип" :options="TYPE_OPTIONS" />

    <div v-if="isWayforpay" class="flex flex-col gap-4 rounded-lg border border-indigo-200 bg-indigo-50/50 p-4">
      <p class="text-sm font-medium text-slate-700">Налаштування Wayforpay</p>

      <FormTextField
        v-model="form.payload.wayforpay_config.merchant_account"
        name="wayforpay_config.merchant_account"
        label="Merchant account"
        placeholder="merchant_account"
      />

      <FormTextField
        v-model="form.payload.wayforpay_config.merchant_secret"
        name="wayforpay_config.merchant_secret"
        label="Merchant secret"
        type="password"
        autocomplete="new-password"
        :placeholder="isConfigured ? 'Секрет збережено — залиште порожнім, щоб не змінювати' : 'merchant_secret'"
      />
      <p class="-mt-2 text-xs text-slate-500">
        Секрет зберігається лише на бекенді й ніколи не повертається. Щоб замінити його — введіть нове значення;
        порожнє поле залишає чинний секрет.
      </p>
    </div>

    <FormTextField
      v-model="form.payload.checkbox_payment_type"
      name="checkbox_payment_type"
      label="Тип оплати Checkbox"
      placeholder="Наприклад: CASHLESS"
    />
    <p class="-mt-3 text-xs text-slate-400">Мітка форми оплати для фіскального сервісу Checkbox.</p>

    <FormTextField v-model="form.payload.sort_order" name="sort_order" label="Порядок сортування" type="number" />

    <template #footer>
      <div class="flex justify-end">
        <PrimaryButton type="submit" :loading="isPending">
          {{ isEdit ? 'Зберегти зміни' : 'Створити спосіб оплати' }}
        </PrimaryButton>
      </div>
    </template>
  </Form>
</template>
