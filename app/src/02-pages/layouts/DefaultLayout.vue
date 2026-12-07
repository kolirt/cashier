<script lang="ts" setup>
import {
  BadgePercent,
  Boxes,
  Building2,
  Calculator,
  Carrot,
  ChefHat,
  ClipboardList,
  Coins,
  CreditCard,
  FileText,
  Gift,
  Headset,
  LayoutDashboard,
  LayoutGrid,
  Map as MapIcon,
  Menu as MenuIcon,
  Shapes,
  ScrollText,
  Signpost,
  SlidersHorizontal,
  Store,
  Tag as TagIcon,
  Tags as TagsIcon,
  TicketPercent,
  Truck,
  UserRound,
  Users as UsersIcon,
  UtensilsCrossed,
  X as XIcon
} from 'lucide-vue-next'
import { type Component, computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import { ShopContextSwitcher } from '@/03-widgets/shop-context-switcher'

import { can, useLogoutAction, useMeQuery, useSessionStore } from '@/06-entities/session'

import { RouteNames } from '@/07-shared/config'
import { PrimaryButton, useConfirmModal } from '@/07-shared/ui'

const router = useRouter()
const route = useRoute()
const { isAuthenticated } = useSessionStore()
const meQuery = useMeQuery()
const logout = useLogoutAction()
const { confirm } = useConfirmModal()

const user = computed(() => meQuery.data.value)

type NavItem = { label: string; to: RouteNames; base: string; icon: Component; show: () => boolean }
type NavSection = { title: string; items: NavItem[] }

// can() reads the reactive session store — the nav updates as soon as `me` lands.
// Grouped sections; each item is gated by the same grant as its route middleware.
const sections = computed<NavSection[]>(() => {
  const raw: NavSection[] = [
    {
      title: 'Кол-центр',
      items: [
        { label: 'Робоче місце', to: RouteNames.CallCenter, base: 'call-center', icon: Headset, show: () => can('call-center', 'view') }
      ]
    },
    {
      title: 'Структура',
      items: [
        { label: 'Магазини', to: RouteNames.Shops, base: 'shops', icon: Store, show: () => can('shops', 'view') },
        { label: 'Регіони', to: RouteNames.Regions, base: 'regions', icon: MapIcon, show: () => can('regions', 'view') },
        { label: 'Міста', to: RouteNames.Cities, base: 'cities', icon: Building2, show: () => can('regions', 'view') },
        { label: 'Вулиці', to: RouteNames.Streets, base: 'streets', icon: Signpost, show: () => can('regions', 'view') }
      ]
    },
    {
      title: 'Виробництво',
      items: [
        { label: 'Кухні', to: RouteNames.Kitchens, base: 'kitchens', icon: ChefHat, show: () => can('kitchens', 'view') },
        { label: 'Зони', to: RouteNames.Zones, base: 'zones', icon: Shapes, show: () => can('zones', 'view') }
      ]
    },
    {
      title: 'Каталог',
      items: [
        { label: 'Категорії', to: RouteNames.Categories, base: 'categories', icon: LayoutGrid, show: () => can('catalog', 'view') },
        { label: 'Товари', to: RouteNames.Products, base: 'products', icon: UtensilsCrossed, show: () => can('catalog', 'view') },
        { label: 'Інгредієнти', to: RouteNames.Ingredients, base: 'ingredients', icon: Carrot, show: () => can('catalog', 'view') },
        { label: 'Опції', to: RouteNames.CatalogOptions, base: 'options', icon: SlidersHorizontal, show: () => can('catalog', 'view') },
        { label: 'Теги', to: RouteNames.Tags, base: 'tags', icon: TagsIcon, show: () => can('catalog', 'view') }
      ]
    },
    {
      title: 'Промо',
      items: [
        { label: 'Акції', to: RouteNames.Promotions, base: 'promotions', icon: BadgePercent, show: () => can('promo', 'view') },
        { label: 'Акційні ціни', to: RouteNames.Discounts, base: 'discounts', icon: TagIcon, show: () => can('promo', 'view') },
        { label: 'Промокоди', to: RouteNames.Promocodes, base: 'promocodes', icon: TicketPercent, show: () => can('promo', 'view') },
        { label: 'Сертифікати', to: RouteNames.Certificates, base: 'certificates', icon: Gift, show: () => can('promo', 'view') }
      ]
    },
    {
      title: 'Контент',
      items: [
        { label: 'Сторінки', to: RouteNames.Pages, base: 'pages', icon: FileText, show: () => can('content', 'view') }
      ]
    },
    {
      title: 'Клієнти',
      items: [
        { label: 'Клієнти', to: RouteNames.Clients, base: 'clients', icon: UserRound, show: () => can('clients', 'view') },
        { label: 'Бонусні програми', to: RouteNames.BalanceTypes, base: 'balance-types', icon: Coins, show: () => can('loyalty', 'view') }
      ]
    },
    {
      title: 'Продажі',
      items: [
        { label: 'Замовлення', to: RouteNames.Orders, base: 'orders', icon: ClipboardList, show: () => can('orders', 'view') },
        { label: 'Способи доставки', to: RouteNames.DeliveryMethods, base: 'delivery-methods', icon: Truck, show: () => can('delivery-methods', 'view') },
        { label: 'Способи оплати', to: RouteNames.PaymentMethods, base: 'payment-methods', icon: CreditCard, show: () => can('payment-methods', 'view') }
      ]
    },
    {
      title: 'Фіскалізація',
      items: [
        { label: 'Каси', to: RouteNames.CashRegisters, base: 'cash-registers', icon: Calculator, show: () => can('fiscal', 'view') },
        { label: 'Умови фіскалізації', to: RouteNames.FiscalConditions, base: 'fiscal-conditions', icon: ScrollText, show: () => can('fiscal', 'view') }
      ]
    },
    {
      title: 'Інтеграції',
      items: [
        { label: 'Коди Glovo', to: RouteNames.GlovoMappings, base: 'glovo-mappings', icon: Boxes, show: () => can('settings', 'view') }
      ]
    },
    {
      title: 'Система',
      items: [{ label: 'Користувачі', to: RouteNames.Users, base: 'users', icon: UsersIcon, show: () => can('users', 'view') }]
    }
  ]

  return raw
    .map((section) => ({ ...section, items: section.items.filter((item) => item.show()) }))
    .filter((section) => section.items.length > 0)
})

// A section item is active for its list/create/edit routes (names share a first dotted segment).
const activeBase = computed(() => String(route.name ?? '').split('.')[0])

const isMobileOpen = ref(false)

// Close the mobile drawer whenever navigation completes.
watch(
  () => route.fullPath,
  () => {
    isMobileOpen.value = false
  }
)

async function onLogout() {
  const ok = await confirm({
    title: 'Вихід',
    message: 'Завершити сесію та повернутися на сторінку входу?',
    confirmText: 'Вийти',
    variant: 'danger'
  })
  if (!ok) return

  await logout.mutateAsync()
  router.push({ name: RouteNames.Login })
}
</script>

<template>
  <!-- The page itself never scrolls: the sidebar nav and the content area own
       their independent scroll containers. -->
  <div class="flex h-dvh overflow-hidden bg-slate-50">
    <!-- Mobile scrim -->
    <div
      v-if="isMobileOpen"
      class="fixed inset-0 z-30 bg-slate-900/50 backdrop-blur-sm lg:hidden"
      @click="isMobileOpen = false"
    />

    <!-- Sidebar -->
    <aside
      v-if="isAuthenticated"
      :class="[
        'fixed inset-y-0 left-0 z-40 flex h-dvh w-64 flex-col border-r border-slate-200 bg-white transition-transform duration-200 lg:static lg:translate-x-0',
        isMobileOpen ? 'translate-x-0' : '-translate-x-full'
      ]"
    >
      <div class="flex h-16 items-center justify-between gap-2.5 border-b border-slate-200 px-5">
        <RouterLink :to="{ name: RouteNames.Dashboard }" class="flex items-center gap-2.5">
          <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-900">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="white" stroke-width="2">
              <path
                d="M3 10h18M7 15h4M3 6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"
                stroke-linecap="round"
                stroke-linejoin="round"
              />
            </svg>
          </div>
          <span class="font-display text-lg font-semibold tracking-tight text-slate-900">Cashier</span>
        </RouterLink>

        <button
          type="button"
          class="flex size-9 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 lg:hidden"
          aria-label="Закрити меню"
          @click="isMobileOpen = false"
        >
          <XIcon :size="18" />
        </button>
      </div>

      <!-- The switcher mounts only for users who can list shops; others work within their grants. -->
      <ShopContextSwitcher v-if="can('shops', 'view')" />

      <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5" aria-label="Основна навігація">
        <RouterLink
          :to="{ name: RouteNames.Dashboard }"
          :class="[
            'flex items-center gap-3 rounded-lg px-3 py-2 text-sm transition-colors',
            activeBase === 'dashboard'
              ? 'bg-indigo-50 font-medium text-indigo-700'
              : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
          ]"
        >
          <LayoutDashboard :size="18" :stroke-width="activeBase === 'dashboard' ? 2.4 : 2" />
          Головна
        </RouterLink>

        <div v-for="section in sections" :key="section.title" class="space-y-1">
          <p class="px-3 pb-1 text-xs font-semibold tracking-wide text-slate-400 uppercase">{{ section.title }}</p>
          <RouterLink
            v-for="item in section.items"
            :key="item.to"
            :to="{ name: item.to }"
            :class="[
              'flex items-center gap-3 rounded-lg px-3 py-2 text-sm transition-colors',
              activeBase === item.base
                ? 'bg-indigo-50 font-medium text-indigo-700'
                : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
            ]"
          >
            <component :is="item.icon" :size="18" :stroke-width="activeBase === item.base ? 2.4 : 2" />
            {{ item.label }}
          </RouterLink>
        </div>
      </nav>
    </aside>

    <!-- Content column: the top bar stays put, <main> is the ONLY scroll area. -->
    <div class="flex h-dvh min-w-0 flex-1 flex-col">
      <header class="z-20 shrink-0 border-b border-slate-200 bg-white">
        <div class="flex h-16 items-center justify-between gap-3 px-4 sm:px-6">
          <button
            v-if="isAuthenticated"
            type="button"
            class="flex size-9 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100 lg:hidden"
            aria-label="Відкрити меню"
            @click="isMobileOpen = true"
          >
            <MenuIcon :size="20" />
          </button>

          <div class="flex-1" />

          <div v-if="isAuthenticated" class="flex items-center gap-3">
            <div class="hidden text-right sm:block">
              <p class="text-sm font-medium text-slate-900">{{ user?.name ?? '—' }}</p>
              <p class="text-xs text-slate-500">{{ user?.email }}</p>
            </div>
            <PrimaryButton variant="secondary" size="sm" :loading="logout.isPending.value" @click="onLogout">
              Вийти
            </PrimaryButton>
          </div>
        </div>
      </header>

      <main class="w-full flex-1 overflow-y-auto px-4 py-8 sm:px-6 lg:px-8">
        <slot />
      </main>
    </div>
  </div>
</template>
