<script lang="ts" setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

import { CertificateForm } from '@/04-features/certificate/certificate-form'

import { useCertificateQuery } from '@/06-entities/certificate'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, BackLink } from '@/07-shared/ui'

const route = useRoute()

const certificateId = computed(() => String(route.params.id))

const certificateQuery = useCertificateQuery(() => certificateId.value)

const certificate = computed(() => certificateQuery.data.value)
</script>

<template>
  <div class="mx-auto flex w-full max-w-xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.Certificates }">До списку сертифікатів</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">Редагування сертифіката</h1>
    </PageHeader>

    <p v-if="certificateQuery.isPending.value" class="text-sm text-slate-500">Завантаження…</p>

    <div v-else-if="certificate" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <CertificateForm :key="certificate.id + certificate.updatedAt" :certificate="certificate" @saved="() => {}" />
    </div>
  </div>
</template>
