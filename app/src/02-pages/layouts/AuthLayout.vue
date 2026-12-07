<script lang="ts" setup>
// Split-screen auth shell: branded navy panel + a clean form panel (slotted).
</script>

<template>
  <div class="grid min-h-dvh grid-cols-1 bg-white lg:grid-cols-[1.05fr_1fr]">
    <!-- Brand panel -->
    <aside
      class="relative hidden overflow-hidden bg-slate-950 px-14 py-12 text-white lg:flex lg:flex-col lg:justify-between"
    >
      <!-- Atmosphere: accent glow + fine grid texture -->
      <div
        class="pointer-events-none absolute -top-32 -left-24 h-96 w-96 rounded-full bg-sky-600/30 blur-3xl"
        aria-hidden="true"
      />
      <div
        class="pointer-events-none absolute right-0 bottom-0 h-80 w-80 translate-x-1/3 translate-y-1/3 rounded-full bg-sky-500/20 blur-3xl"
        aria-hidden="true"
      />
      <div
        class="pointer-events-none absolute inset-0 opacity-[0.06]"
        style="
          background-image:
            linear-gradient(to right, white 1px, transparent 1px), linear-gradient(to bottom, white 1px, transparent 1px);
          background-size: 44px 44px;
        "
        aria-hidden="true"
      />

      <div class="relative flex items-center gap-3">
        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-500 shadow-lg shadow-sky-500/30">
          <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="white" stroke-width="2">
            <path d="M3 10h18M7 15h4M3 6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
        </div>
        <span class="font-display text-xl font-semibold tracking-tight">Cashier</span>
      </div>

      <div class="relative max-w-md">
        <h2 class="font-display text-4xl leading-tight font-semibold tracking-tight">
          Керуйте касою впевнено.
        </h2>
        <p class="mt-4 text-sm leading-relaxed text-slate-300">
          Продажі, зміни та звірка — в одній операторській консолі. Увійдіть, щоб продовжити роботу своєї команди.
        </p>

        <ul class="mt-8 space-y-3 text-sm text-slate-300">
          <li class="flex items-center gap-3">
            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-white/10">
              <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5">
                <path d="M20 6 9 17l-5-5" stroke-linecap="round" stroke-linejoin="round" />
              </svg>
            </span>
            Підсумки в реальному часі по кожній касі
          </li>
          <li class="flex items-center gap-3">
            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-white/10">
              <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5">
                <path d="M20 6 9 17l-5-5" stroke-linecap="round" stroke-linejoin="round" />
              </svg>
            </span>
            Захищений сесією доступ, готовий до аудиту
          </li>
        </ul>
      </div>

      <p class="relative text-xs text-slate-500">© {{ new Date().getFullYear() }} Cashier. Усі права захищено.</p>
    </aside>

    <!-- Form panel -->
    <main class="flex items-center justify-center px-6 py-12 sm:px-10">
      <div class="w-full max-w-sm">
        <slot />
      </div>
    </main>
  </div>
</template>
