<script lang="ts" setup>
import { type Rule, useForm } from '@kolirt/vue-validation-kit'
import { required } from '@kolirt/vue-validation-kit/rules'
import { computed, watch } from 'vue'

import {
  type DeliveryMethod,
  type DeliveryMethodType,
  useCreateDeliveryMethodAction,
  useUpdateDeliveryMethodAction
} from '@/06-entities/delivery-method'

import { type Region, useRegionsQuery } from '@/06-entities/region'

import { useActiveShop } from '@/06-entities/shop'

import { Form, FormTextField, PrimaryButton, Select, TranslatableInput } from '@/07-shared/ui'

import type { DeliveryMethodFormProps } from '../interface'

const TYPE_OPTIONS = [
  { value: 'courier', label: "Кур'єр" },
  { value: 'pickup', label: 'Самовивіз' }
]

const props = withDefaults(defineProps<DeliveryMethodFormProps>(), {
  deliveryMethod: null
})

const emit = defineEmits<{ saved: [deliveryMethod: DeliveryMethod] }>()

const isEdit = computed(() => Boolean(props.deliveryMethod))

// The shop comes from the global context on create; on edit it is derived
// from the record's (fixed) region once regions load.
const { activeShop, shops } = useActiveShop()

const createDeliveryMethod = useCreateDeliveryMethodAction()
const updateDeliveryMethod = useUpdateDeliveryMethodAction()

type DeliveryMethodFormPayload = {
  region_id: string | null
  type: DeliveryMethodType
  sort_order: number
  name: Record<string, string>
}

const form = useForm<DeliveryMethodFormPayload>(
  {
    region_id: props.deliveryMethod?.region_id ?? null,
    type: props.deliveryMethod?.type ?? 'courier',
    sort_order: props.deliveryMethod?.sort_order ?? 0,
    name: { ...(props.deliveryMethod?.name ?? {}) }
  },
  {
    region_id: [required()]
  }
)

const allRegionsQuery = useRegionsQuery({ page: 1, perPage: 100 })
const allRegions = computed(() => allRegionsQuery.data.value?.items ?? [])

const ownerShop = computed(() => {
  if (props.deliveryMethod) {
    const region = allRegions.value.find((item) => item.id === props.deliveryMethod!.region_id)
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
  if (props.deliveryMethod) return Object.keys(props.deliveryMethod.name)
  return []
})

watch(
  languages,
  (locales) => {
    for (const locale of locales) {
      if (!(locale in form.payload.name)) form.payload.name[locale] = null as unknown as string
    }

    const rules: Record<string, Rule[]> = { region_id: [required()] }
    for (const locale of locales) rules[`name.${locale}`] = [required()]
    form.setRules(rules)
  },
  { immediate: true }
)

function regionName(region: Region): string {
  const shop = shops.value.find((item) => item.id === region.shop_id)
  const byDefault = shop ? region.name[shop.default_language] : undefined
  return byDefault ?? Object.values(region.name)[0] ?? '—'
}

const isPending = computed(() => createDeliveryMethod.isPending.value || updateDeliveryMethod.isPending.value)

async function onSubmit() {
  try {
    await form.validate()
  } catch {
    return
  }

  const name: Record<string, string> = {}
  for (const locale of languages.value) name[locale] = form.payload.name[locale] ?? ''

  const sortOrder = Number(form.payload.sort_order ?? 0) || 0

  try {
    const type = form.payload.type ?? 'courier'
    const response = props.deliveryMethod
      ? await updateDeliveryMethod.mutateAsync({
          id: props.deliveryMethod.id,
          payload: { name, type, sort_order: sortOrder },
          form
        })
      : await createDeliveryMethod.mutateAsync({
          payload: { region_id: form.payload.region_id ?? '', name, type, sort_order: sortOrder },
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
      placeholder="Назва способу доставки"
    />
    <p v-else class="text-sm text-slate-400">Оберіть магазин у сайдбарі, щоб заповнити назви мовами магазину.</p>

    <Select v-model="form.payload.type" name="type" label="Тип" :options="TYPE_OPTIONS" />

    <FormTextField v-model="form.payload.sort_order" name="sort_order" label="Порядок сортування" type="number" />

    <template #footer>
      <div class="flex justify-end">
        <PrimaryButton type="submit" :loading="isPending">
          {{ isEdit ? 'Зберегти зміни' : 'Створити спосіб доставки' }}
        </PrimaryButton>
      </div>
    </template>
  </Form>
</template>
