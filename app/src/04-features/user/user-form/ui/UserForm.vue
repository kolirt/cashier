<script lang="ts" setup>
import { useForm } from '@kolirt/vue-validation-kit'
import { email, min, required } from '@kolirt/vue-validation-kit/rules'
import { computed } from 'vue'

import { type User, useCreateUserAction, useUpdateUserAction } from '@/06-entities/user'

import { Form, FormTextField, PrimaryButton } from '@/07-shared/ui'

import type { UserFormProps } from '../interface'

const props = withDefaults(defineProps<UserFormProps>(), {
  user: null
})

const emit = defineEmits<{ saved: [user: User] }>()

const isEdit = computed(() => Boolean(props.user))

const createUser = useCreateUserAction()
const updateUser = useUpdateUserAction()

type UserFormPayload = {
  name: string
  email: string
  password: string
}

// Password is required on create; optional (min 8 when filled) on edit.
const form = useForm<UserFormPayload>(
  {
    name: props.user?.name ?? null,
    email: props.user?.email ?? null,
    password: null
  },
  {
    name: [required(), min(2)],
    email: [required(), email()],
    password: props.user ? [min(8)] : [required(), min(8)]
  }
)

const isPending = computed(() => createUser.isPending.value || updateUser.isPending.value)

async function onSubmit() {
  try {
    await form.validate()
  } catch {
    return
  }

  try {
    if (props.user) {
      const response = await updateUser.mutateAsync({
        id: props.user.id,
        payload: {
          name: form.payload.name ?? '',
          email: form.payload.email ?? '',
          // Omit the password entirely when left blank.
          ...(form.payload.password ? { password: form.payload.password } : {})
        },
        form
      })
      emit('saved', response.result)
    } else {
      const response = await createUser.mutateAsync({
        payload: {
          name: form.payload.name ?? '',
          email: form.payload.email ?? '',
          password: form.payload.password ?? ''
        },
        form
      })
      emit('saved', response.result)
    }
  } catch {
    // Field errors are already on the form; other errors surface via the toast handler.
  }
}
</script>

<template>
  <Form :form="form" @submit="onSubmit">
    <FormTextField v-model="form.payload.name" name="name" label="Ім’я" placeholder="Ім’я Прізвище" :auto-focus="!isEdit" />

    <FormTextField
      v-model="form.payload.email"
      name="email"
      label="Електронна пошта"
      type="email"
      placeholder="user@company.com"
      autocomplete="off"
    />

    <FormTextField
      v-model="form.payload.password"
      name="password"
      :label="isEdit ? 'Новий пароль (необов’язково)' : 'Пароль'"
      type="password"
      placeholder="••••••••"
      autocomplete="new-password"
    />

    <template #footer>
      <div class="flex justify-end">
        <PrimaryButton type="submit" :loading="isPending">
          {{ isEdit ? 'Зберегти зміни' : 'Створити користувача' }}
        </PrimaryButton>
      </div>
    </template>
  </Form>
</template>
