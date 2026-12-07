<script lang="ts" setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

import { ShopForm } from '@/04-features/shop/shop-form'

import { useShopQuery } from '@/06-entities/shop'

import { RouteNames } from '@/07-shared/config'
import { PageHeader, BackLink } from '@/07-shared/ui'

const route = useRoute()

const shopId = computed(() => String(route.params.id))

const shopQuery = useShopQuery(() => shopId.value)

const shop = computed(() => shopQuery.data.value)
</script>

<template>
  <div class="mx-auto flex w-full max-w-xl flex-col gap-6">
    <PageHeader>
      <BackLink :to="{ name: RouteNames.Shops }">До списку магазинів</BackLink>
      <h1 class="font-display mt-2 text-2xl font-semibold tracking-tight text-slate-900">
        {{ shop ? shop.name : 'Магазин' }}
      </h1>
      <p v-if="shop" class="mt-1 text-sm text-slate-500">{{ shop.domain ?? 'Магазин Glovo' }}</p>
    </PageHeader>

    <p v-if="shopQuery.isPending.value" class="text-sm text-slate-500">Завантаження…</p>

    <div v-else-if="shop" class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
      <!-- key: remount the form when the record changes so useForm picks fresh defaults -->
      <ShopForm :key="shop.id + shop.updatedAt" :shop="shop" />
    </div>
  </div>
</template>
