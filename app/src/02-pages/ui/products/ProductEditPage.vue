<script lang="ts" setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

import { ProductForm } from '@/04-features/product/product-form'
import { ProductVariationsEditor } from '@/04-features/product/product-variations-editor'

import { useProductQuery } from '@/06-entities/product'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, BackLink } from '@/07-shared/ui'

const route = useRoute()

const productId = computed(() => String(route.params.id))

const productQuery = useProductQuery(() => productId.value)

const product = computed(() => productQuery.data.value)
</script>

<template>
  <div class="mx-auto flex w-full max-w-2xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.Products }">До списку товарів</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">Редагування товару</h1>
    </PageHeader>

    <p v-if="productQuery.isPending.value" class="text-sm text-slate-500">Завантаження…</p>

    <template v-else-if="product">
      <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <!-- key: remount the form when the record changes so useForm picks fresh defaults -->
        <ProductForm :key="product.id + product.updatedAt" :product="product" @saved="() => {}" />
      </div>

      <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <ProductVariationsEditor :product-id="product.id" />
      </div>
    </template>
  </div>
</template>
