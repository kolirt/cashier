<script lang="ts" setup>
import { useForm } from '@kolirt/vue-validation-kit'
import { required } from '@kolirt/vue-validation-kit/rules'
import { computed, ref, watch } from 'vue'

import { useCategoriesQuery } from '@/06-entities/category'

import { type Promocode, type PromocodeType, useCreatePromocodeAction, useUpdatePromocodeAction } from '@/06-entities/promocode'

import { useProductsQuery } from '@/06-entities/product'

import { useRegionsQuery } from '@/06-entities/region'

import { useActiveShop } from '@/06-entities/shop'

import { Checkbox, DatePicker, Form, FormTextField, MultiSelect, PrimaryButton, Select } from '@/07-shared/ui'
import { fromCents, toCents } from '@/07-shared/utils'

import type { PromocodeFormProps } from '../interface'

const props = withDefaults(defineProps<PromocodeFormProps>(), {
  promocode: null
})

const emit = defineEmits<{ saved: [promocode: Promocode] }>()

const isEdit = computed(() => Boolean(props.promocode))

const TYPE_OPTIONS: Array<{ value: PromocodeType; label: string }> = [
  { value: 'free_delivery', label: 'Безкоштовна доставка' },
  { value: 'order_discount', label: 'Знижка на замовлення' },
  { value: 'product_discount', label: 'Знижка на товари' },
  { value: 'category_discount', label: 'Знижка на категорії' }
]

const MODE_OPTIONS = [
  { value: 'percent', label: 'Відсоток, %' },
  { value: 'amount', label: 'Фіксована, ₴' }
]

const { activeShop, shops } = useActiveShop()

const regionsQuery = useRegionsQuery({ page: 1, perPage: 100 })
const regions = computed(() => regionsQuery.data.value?.items ?? [])

const createPromocode = useCreatePromocodeAction()
const updatePromocode = useUpdatePromocodeAction()

type PromocodeFormPayload = {
  region_id: string | null
  code: string
  type: PromocodeType
}

const form = useForm<PromocodeFormPayload>(
  {
    region_id: props.promocode?.region_id ?? null,
    code: props.promocode?.code ?? '',
    type: props.promocode?.type ?? 'order_discount'
  },
  {
    region_id: [required()],
    code: [required()],
    type: [required()]
  }
)

// Discount size — a single value driven by the percent/amount mode switch.
const discountMode = ref<'percent' | 'amount'>(props.promocode?.amount != null ? 'amount' : 'percent')
const discountValue = ref<number | string>(
  props.promocode?.amount != null
    ? fromCents(props.promocode.amount)
    : (props.promocode?.percent ?? '')
)

// Flags.
const canUsedWithPromotions = ref(props.promocode?.can_used_with_promotions ?? false)
const isUsedOnce = ref(props.promocode?.is_used_once ?? false)
const isPersonal = ref(props.promocode?.is_personal ?? false)
const firstOrderOnly = ref(props.promocode?.first_order_only ?? false)

// Limits and window.
const minOrderAmount = ref<number | string>(props.promocode?.min_order_amount != null ? fromCents(props.promocode.min_order_amount) : '')
const maxDiscount = ref<number | string>(props.promocode?.max_discount != null ? fromCents(props.promocode.max_discount) : '')
const limit = ref<number | string>(props.promocode?.limit ?? '')
const startedAt = ref<string | null>(props.promocode?.started_at ? props.promocode.started_at.slice(0, 10) : null)
const expiredAt = ref<string | null>(props.promocode?.expired_at ? props.promocode.expired_at.slice(0, 10) : null)

// Type-scoped relations.
const productIds = ref<string[]>([...(props.promocode?.product_ids ?? [])])
const categoryIds = ref<string[]>([...(props.promocode?.category_ids ?? [])])

const ownerShop = computed(() => {
  if (props.promocode) {
    const region = regions.value.find((item) => item.id === props.promocode!.region_id)
    return region ? (shops.value.find((shop) => shop.id === region.shop_id) ?? null) : null
  }
  return activeShop.value
})

const regionOptions = computed(() =>
  regions.value
    .filter((region) => region.shop_id === ownerShop.value?.id)
    .map((region) => ({ value: region.id, label: localName(region) }))
)

const regionId = computed(() => form.payload.region_id ?? undefined)

const productsQuery = useProductsQuery(() => ({ page: 1, perPage: 100, region_id: regionId.value }))
const categoriesQuery = useCategoriesQuery(() => ({ page: 1, perPage: 100, region_id: regionId.value }))

const productOptions = computed(() => (productsQuery.data.value?.items ?? []).map((item) => ({ value: item.id, label: localName(item) })))
const categoryOptions = computed(() => (categoriesQuery.data.value?.items ?? []).map((item) => ({ value: item.id, label: localName(item) })))

const showDiscountValue = computed(() => form.payload.type !== 'free_delivery')
const showProducts = computed(() => form.payload.type === 'product_discount')
const showCategories = computed(() => form.payload.type === 'category_discount')

// Switching the global shop context on create invalidates region-bound choices.
watch(ownerShop, () => {
  if (!isEdit.value) form.payload.region_id = null
})

watch(
  () => form.payload.region_id,
  () => {
    if (isEdit.value) return
    productIds.value = []
    categoryIds.value = []
  }
)

function localName(record: { name: Record<string, string> }): string {
  const byDefault = ownerShop.value ? record.name[ownerShop.value.default_language] : undefined
  return byDefault ?? Object.values(record.name)[0] ?? '—'
}

function toNullableCents(value: number | string): number | null {
  if (value === '') return null
  return toCents(value)
}

function toNullableInt(value: number | string): number | null {
  if (value === '') return null
  return Number(value)
}

const isPending = computed(() => createPromocode.isPending.value || updatePromocode.isPending.value)

async function onSubmit() {
  try {
    await form.validate()
  } catch {
    return
  }

  const type = (form.payload.type ?? 'order_discount') as PromocodeType

  let percent: number | null = null
  let amount: number | null = null
  if (type !== 'free_delivery') {
    if (discountMode.value === 'percent') percent = Number(discountValue.value) || 0
    else amount = toCents(discountValue.value)
  }

  const shared = {
    code: (form.payload.code ?? '').trim(),
    type,
    percent,
    amount,
    can_used_with_promotions: canUsedWithPromotions.value,
    is_used_once: isUsedOnce.value,
    is_personal: isPersonal.value,
    first_order_only: firstOrderOnly.value,
    min_order_amount: toNullableCents(minOrderAmount.value),
    max_discount: toNullableCents(maxDiscount.value),
    limit: toNullableInt(limit.value),
    started_at: startedAt.value || null,
    expired_at: expiredAt.value || null,
    product_ids: type === 'product_discount' ? productIds.value : [],
    category_ids: type === 'category_discount' ? categoryIds.value : []
  }

  try {
    const response = props.promocode
      ? await updatePromocode.mutateAsync({ id: props.promocode.id, payload: shared, form })
      : await createPromocode.mutateAsync({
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

    <FormTextField v-model="form.payload.code" name="code" label="Код" placeholder="SALE2024" class="font-mono" />

    <Select v-model="form.payload.type" name="type" label="Тип" :options="TYPE_OPTIONS" placeholder="Оберіть тип…" />

    <div v-if="showDiscountValue" class="grid grid-cols-1 gap-4 sm:grid-cols-[10rem_1fr]">
      <div class="flex flex-col gap-1.5">
        <label class="text-sm font-medium text-slate-700">Формат</label>
        <Select v-model="discountMode" :options="MODE_OPTIONS" size="md" />
      </div>

      <FormTextField
        v-model="discountValue"
        :name="discountMode === 'percent' ? 'percent' : 'amount'"
        :label="discountMode === 'percent' ? 'Знижка, %' : 'Знижка, ₴'"
        type="number"
        min="0"
        :max="discountMode === 'percent' ? '100' : undefined"
        :step="discountMode === 'percent' ? '1' : '0.01'"
        placeholder="0"
      />
    </div>
    <p v-else class="text-sm text-slate-400">Промокод робить доставку безкоштовною — розмір знижки не потрібен.</p>

    <MultiSelect
      v-if="showProducts"
      v-model="productIds"
      label="Товари"
      :options="productOptions"
      :disabled="!form.payload.region_id"
      placeholder="Оберіть товари…"
    />

    <MultiSelect
      v-if="showCategories"
      v-model="categoryIds"
      label="Категорії"
      :options="categoryOptions"
      :disabled="!form.payload.region_id"
      placeholder="Оберіть категорії…"
    />

    <div class="flex flex-col gap-3 rounded-lg border border-slate-200 bg-slate-50/60 p-4">
      <p class="text-sm font-medium text-slate-700">Правила застосування</p>
      <Checkbox v-model="canUsedWithPromotions">Діє разом з акціями</Checkbox>
      <Checkbox v-model="isUsedOnce">Одноразовий для клієнта</Checkbox>
      <Checkbox v-model="isPersonal">Персональний</Checkbox>
      <Checkbox v-model="firstOrderOnly">Лише перше замовлення</Checkbox>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
      <FormTextField v-model="minOrderAmount" name="min_order_amount" label="Мін. сума замовлення, ₴" type="number" min="0" step="0.01" placeholder="Без обмеження" />
      <FormTextField v-model="maxDiscount" name="max_discount" label="Стеля знижки, ₴" type="number" min="0" step="0.01" placeholder="Без стелі" />
    </div>

    <FormTextField v-model="limit" name="limit" label="Ліміт використань" type="number" min="0" placeholder="Без ліміту" />

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
      <DatePicker v-model="startedAt" name="started_at" label="Діє з" />

      <DatePicker v-model="expiredAt" name="expired_at" label="Діє до" />
    </div>

    <template #footer>
      <div class="flex justify-end">
        <PrimaryButton type="submit" :loading="isPending">
          {{ isEdit ? 'Зберегти зміни' : 'Створити промокод' }}
        </PrimaryButton>
      </div>
    </template>
  </Form>
</template>
