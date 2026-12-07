<script lang="ts" setup>
import { useForm } from '@kolirt/vue-validation-kit'
import { email, min, required } from '@kolirt/vue-validation-kit/rules'
import { ref } from 'vue'
import { useRouter } from 'vue-router'

import { useLoginAction } from '@/06-entities/session'

import { RouteNames } from '@/07-shared/config'
import { Form, FormTextField, PrimaryButton, TextButton } from '@/07-shared/ui'

type LoginForm = {
  email: string
  password: string
}

const router = useRouter()
const login = useLoginAction()

const showPassword = ref(false)

const form = useForm<LoginForm>(
  {
    email: null,
    password: null
  },
  {
    email: [required(), email()],
    password: [required(), min(6)]
  }
)

async function onSubmit() {
  try {
    await form.validate()
  } catch {
    return
  }

  try {
    // `form` is the validation-kit sink: server 422 `errors` map onto the fields
    // via http-request → options.form.addError(field, message).
    await login.mutateAsync({
      payload: {
        email: form.payload.email ?? '',
        password: form.payload.password ?? ''
      },
      form
    })
    router.push({ name: RouteNames.Dashboard })
  } catch {
    // Field errors are already on the form; other errors surface via the toast handler.
  }
}
</script>

<template>
  <div class="flex flex-col gap-8">
    <!-- Mobile wordmark (brand panel is hidden < lg) -->
    <div class="flex items-center gap-2.5 lg:hidden">
      <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-900">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="white" stroke-width="2">
          <path d="M3 10h18M7 15h4M3 6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
      </div>
      <span class="font-display text-lg font-semibold tracking-tight text-slate-900">Cashier</span>
    </div>

    <div>
      <h1 class="font-display text-2xl font-semibold tracking-tight text-slate-900">Вхід</h1>
      <p class="mt-1.5 text-sm text-slate-500">Введіть свої облікові дані для доступу до адмін-панелі.</p>
    </div>

    <Form :form="form" @submit="onSubmit">
      <FormTextField
        v-model="form.payload.email"
        name="email"
        label="Електронна пошта"
        type="email"
        placeholder="you@company.com"
        autocomplete="username"
        :auto-focus="true"
      />

      <div class="flex flex-col gap-1.5">
        <FormTextField
          v-model="form.payload.password"
          name="password"
          label="Пароль"
          :type="showPassword ? 'text' : 'password'"
          placeholder="••••••••"
          autocomplete="current-password"
        />
        <TextButton variant="primary" size="sm" class="self-end text-xs font-medium" @click="showPassword = !showPassword">
          {{ showPassword ? 'Приховати пароль' : 'Показати пароль' }}
        </TextButton>
      </div>

      <template #footer>
        <PrimaryButton type="submit" size="lg" :block="true" :loading="login.isPending.value">Увійти</PrimaryButton>
      </template>
    </Form>
  </div>
</template>
