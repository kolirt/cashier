<script lang="ts" setup>
import { useRouter } from 'vue-router'

import { ProductForm } from '@/04-features/product/product-form'

import type { Product } from '@/06-entities/product'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, BackLink } from '@/07-shared/ui'

const router = useRouter()

// After creation jump straight to editing — variations (prices) are added there.
function onSaved(product: Product) {
  router.push({ name: RouteNames.ProductEdit, params: { id: product.id } })
}
</script>

<template>
  <div class="mx-auto flex w-full max-w-2xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.Products }">До списку товарів</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">Новий товар</h1>
      <p class="mt-1 text-sm text-slate-500">Після створення додайте варіації з цінами на сторінці редагування.</p>
    </PageHeader>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <ProductForm @saved="onSaved" />
    </div>
  </div>
</template>
