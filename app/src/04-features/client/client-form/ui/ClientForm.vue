<script lang="ts" setup>
import { useForm } from '@kolirt/vue-validation-kit'
import { computed, ref } from 'vue'

import {
  type Client,
  useCreateClientAction,
  useToggleClientActiveAction,
  useUpdateClientAction
} from '@/06-entities/client'

import { useActiveShop } from '@/06-entities/shop'

import { Checkbox, DatePicker, Form, FormTextarea, FormTextField, PrimaryButton } from '@/07-shared/ui'

import type { ClientFormProps } from '../interface'

const props = withDefaults(defineProps<ClientFormProps>(), {
  client: null
})

const emit = defineEmits<{ saved: [client: Client] }>()

const isEdit = computed(() => Boolean(props.client))

const { activeShop } = useActiveShop()

const createClient = useCreateClientAction()
const updateClient = useUpdateClientAction()
const toggleActive = useToggleClientActiveAction()

type ClientFormPayload = {
  name: string | null
  phone: string | null
  email: string | null
  // ISO date or null; lives in the payload so ValidationField binds the DatePicker.
  birth_date: string | null
  note: string | null
}

const form = useForm<ClientFormPayload>(
  {
    name: props.client?.name ?? null,
    phone: props.client?.phone ?? null,
    email: props.client?.email ?? null,
    birth_date: props.client?.birth_date ?? null,
    note: props.client?.note ?? null
  },
  {}
)

// Not part of the PUT payload — toggled separately via the toggle-active endpoint.
const isActive = ref(props.client?.is_active ?? true)

const isPending = computed(() => createClient.isPending.value || updateClient.isPending.value || toggleActive.isPending.value)

async function onSubmit() {
  try {
    await form.validate()
  } catch {
    return
  }

  const phone = (form.payload.phone ?? '').trim() || null
  const email = (form.payload.email ?? '').trim() || null

  if (!phone && !email) {
    form.addError('phone', 'Вкажіть телефон або email.')
    form.addError('email', 'Вкажіть телефон або email.')
    return
  }

  const name = (form.payload.name ?? '').trim() || null
  const note = (form.payload.note ?? '').trim() || null

  try {
    let response

    if (props.client) {
      response = await updateClient.mutateAsync({
        id: props.client.id,
        payload: {
          name,
          phone,
          email,
          birth_date: form.payload.birth_date || null,
          note
        },
        form
      })

      if (isActive.value !== props.client.is_active) {
        response = await toggleActive.mutateAsync(props.client.id)
      }
    } else {
      response = await createClient.mutateAsync({
        payload: {
          shop_id: activeShop.value?.id ?? '',
          name,
          phone,
          email,
          birth_date: form.payload.birth_date || null,
          note,
          is_active: true
        },
        form
      })
    }

    emit('saved', response.result)
  } catch {
    // Field errors are on the form; other errors surface via the toast handler.
  }
}
</script>

<template>
  <Form :form="form" @submit="onSubmit">
    <FormTextField v-model="form.payload.name" name="name" label="Ім'я" placeholder="Ім'я клієнта" />

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
      <FormTextField v-model="form.payload.phone" name="phone" label="Телефон" type="tel" placeholder="+380…" />
      <FormTextField v-model="form.payload.email" name="email" label="Email" type="email" placeholder="client@example.com" />
    </div>
    <p class="-mt-2 text-xs text-slate-400">Потрібно вказати хоча б одне: телефон або email.</p>

    <DatePicker v-model="form.payload.birth_date" name="birth_date" label="Дата народження" />

    <FormTextarea v-model="form.payload.note" name="note" label="Примітка" placeholder="Внутрішня примітка про клієнта" />

    <Checkbox v-if="isEdit" v-model="isActive">Клієнт активний</Checkbox>

    <template #footer>
      <div class="flex justify-end">
        <PrimaryButton type="submit" :loading="isPending">
          {{ isEdit ? 'Зберегти зміни' : 'Створити клієнта' }}
        </PrimaryButton>
      </div>
    </template>
  </Form>
</template>
