<script lang="ts" setup>
import { type Rule, useForm } from '@kolirt/vue-validation-kit'
import { required } from '@kolirt/vue-validation-kit/rules'
import { computed, ref, watch } from 'vue'

import { type City, useCitiesQuery } from '@/06-entities/city'

import { type Region, useRegionsQuery } from '@/06-entities/region'

import { useActiveShop } from '@/06-entities/shop'

import { type Street, useCreateStreetAction, useUpdateStreetAction } from '@/06-entities/street'

import { Form, PrimaryButton, Select, TranslatableInput } from '@/07-shared/ui'

import type { StreetFormProps } from '../interface'

const props = withDefaults(defineProps<StreetFormProps>(), {
  street: null
})

const emit = defineEmits<{ saved: [street: Street] }>()

const isEdit = computed(() => Boolean(props.street))

// The shop comes from the global context on create; on edit it is derived
// from the record's fixed city → region chain. The region → city cascade stays local.
const { activeShop, shops } = useActiveShop()

const regionId = ref<string | null>(null)

// All regions load once; the visible options are narrowed to the owner shop client-side
// (the full set is needed on edit to resolve the city → region → shop chain).
const regionsQuery = useRegionsQuery({ page: 1, perPage: 100 })
const regions = computed(() => regionsQuery.data.value?.items ?? [])

const citiesQuery = useCitiesQuery(() => ({ page: 1, perPage: 100, region_id: regionId.value || undefined }))
const cities = computed(() => citiesQuery.data.value?.items ?? [])

const createStreet = useCreateStreetAction()
const updateStreet = useUpdateStreetAction()

type StreetFormPayload = {
  city_id: string | null
  name: Record<string, string>
}

const form = useForm<StreetFormPayload>(
  {
    city_id: props.street?.city_id ?? null,
    name: { ...(props.street?.name ?? {}) }
  },
  {
    city_id: [required()]
  }
)

const ownerShop = computed(() => {
  if (props.street) {
    const region = regionId.value ? (regions.value.find((item) => item.id === regionId.value) ?? null) : null
    return region ? (shops.value.find((shop) => shop.id === region.shop_id) ?? null) : null
  }
  return activeShop.value
})

// Edit mode: derive the region from the fixed city once cities load.
watch([cities, () => form.payload.city_id], () => {
  if (isEdit.value && !regionId.value && form.payload.city_id) {
    const city = cities.value.find((item) => item.id === form.payload.city_id)
    if (city) regionId.value = city.region_id
  }
})

// Create mode: an upstream change invalidates the downstream selection.
watch(
  () => activeShop.value?.id,
  () => {
    if (!isEdit.value) {
      regionId.value = null
      form.payload.city_id = null
    }
  }
)
watch(regionId, () => {
  if (!isEdit.value) form.payload.city_id = null
})

const languages = computed(() => {
  if (ownerShop.value) return ownerShop.value.languages
  if (props.street) return Object.keys(props.street.name)
  return []
})

watch(
  languages,
  (locales) => {
    for (const locale of locales) {
      if (!(locale in form.payload.name)) form.payload.name[locale] = null as unknown as string
    }

    const rules: Record<string, Rule[]> = { city_id: [required()] }
    for (const locale of locales) rules[`name.${locale}`] = [required()]
    form.setRules(rules)
  },
  { immediate: true }
)

function regionName(region: Region): string {
  const byDefault = ownerShop.value ? region.name[ownerShop.value.default_language] : undefined
  return byDefault ?? Object.values(region.name)[0] ?? '—'
}

function cityLabel(city: City): string {
  const byDefault = ownerShop.value ? city.name[ownerShop.value.default_language] : undefined
  return byDefault ?? Object.values(city.name)[0] ?? '—'
}

const regionOptions = computed(() =>
  regions.value
    .filter((region) => region.shop_id === ownerShop.value?.id)
    .map((region) => ({ value: region.id, label: regionName(region) }))
)
const cityOptions = computed(() => cities.value.map((city) => ({ value: city.id, label: cityLabel(city) })))

const isPending = computed(() => createStreet.isPending.value || updateStreet.isPending.value)

async function onSubmit() {
  try {
    await form.validate()
  } catch {
    return
  }

  const name: Record<string, string> = {}
  for (const locale of languages.value) name[locale] = form.payload.name[locale] ?? ''

  try {
    const response = props.street
      ? await updateStreet.mutateAsync({ id: props.street.id, payload: { name }, form })
      : await createStreet.mutateAsync({ payload: { city_id: form.payload.city_id ?? '', name }, form })
    emit('saved', response.result)
  } catch {
    // Field errors are on the form; other errors surface via the toast handler.
  }
}
</script>

<template>
  <Form :form="form" @submit="onSubmit">
    <Select
      v-model="regionId"
      label="Регіон"
      :options="regionOptions"
      :disabled="isEdit"
      placeholder="Оберіть регіон…"
    />

    <Select
      v-model="form.payload.city_id"
      name="city_id"
      label="Місто"
      :options="cityOptions"
      :disabled="isEdit || !regionId"
      :placeholder="regionId ? 'Оберіть місто…' : 'Спочатку оберіть регіон'"
    />

    <TranslatableInput
      v-if="languages.length"
      v-model="form.payload.name"
      name="name"
      label="Назва"
      :languages="languages"
      :default-language="ownerShop?.default_language ?? languages[0]"
      placeholder="Назва вулиці"
    />
    <p v-else class="text-sm text-slate-400">Оберіть магазин у сайдбарі, щоб заповнити назви мовами магазину.</p>

    <template #footer>
      <div class="flex justify-end">
        <PrimaryButton type="submit" :loading="isPending">
          {{ isEdit ? 'Зберегти зміни' : 'Створити вулицю' }}
        </PrimaryButton>
      </div>
    </template>
  </Form>
</template>
