<script lang="ts" setup>
import { type Rule, useForm } from '@kolirt/vue-validation-kit'
import { required } from '@kolirt/vue-validation-kit/rules'
import { computed, watch } from 'vue'

import { type City, useCreateCityAction, useUpdateCityAction } from '@/06-entities/city'

import { type Region, useRegionsQuery } from '@/06-entities/region'

import { useActiveShop } from '@/06-entities/shop'

import { Form, FormTextField, PrimaryButton, Select, TranslatableInput } from '@/07-shared/ui'

import type { CityFormProps } from '../interface'

const props = withDefaults(defineProps<CityFormProps>(), {
  city: null
})

const emit = defineEmits<{ saved: [city: City] }>()

const isEdit = computed(() => Boolean(props.city))

// The shop comes from the global context on create; on edit it is derived
// from the record's (fixed) region once regions load.
const { activeShop, shops } = useActiveShop()

const createCity = useCreateCityAction()
const updateCity = useUpdateCityAction()

type CityFormPayload = {
  region_id: string | null
  sort_order: number
  name: Record<string, string>
}

const form = useForm<CityFormPayload>(
  {
    region_id: props.city?.region_id ?? null,
    sort_order: props.city?.sort_order ?? 0,
    name: { ...(props.city?.name ?? {}) }
  },
  {
    region_id: [required()]
  }
)

const allRegionsQuery = useRegionsQuery({ page: 1, perPage: 100 })
const allRegions = computed(() => allRegionsQuery.data.value?.items ?? [])

const ownerShop = computed(() => {
  if (props.city) {
    const region = allRegions.value.find((item) => item.id === props.city!.region_id)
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
  if (props.city) return Object.keys(props.city.name)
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

const isPending = computed(() => createCity.isPending.value || updateCity.isPending.value)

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
    const response = props.city
      ? await updateCity.mutateAsync({
          id: props.city.id,
          payload: { name, sort_order: sortOrder },
          form
        })
      : await createCity.mutateAsync({
          payload: { region_id: form.payload.region_id ?? '', name, sort_order: sortOrder },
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
      placeholder="Назва міста"
    />
    <p v-else class="text-sm text-slate-400">Оберіть магазин у сайдбарі, щоб заповнити назви мовами магазину.</p>

    <FormTextField v-model="form.payload.sort_order" name="sort_order" label="Порядок сортування" type="number" />

    <template #footer>
      <div class="flex justify-end">
        <PrimaryButton type="submit" :loading="isPending">
          {{ isEdit ? 'Зберегти зміни' : 'Створити місто' }}
        </PrimaryButton>
      </div>
    </template>
  </Form>
</template>
