<template>
  <main class="mx-auto max-w-7xl space-y-6 p-6 text-gray-950">
    <Head :title="`Users — ${frontends[frontend]}`" />
    <h1 class="text-2xl font-semibold">DataTable Playground</h1>
    <nav aria-label="Frontend" class="flex flex-wrap gap-4 text-sm">
      <a
        v-for="(label, key) in frontends"
        :key="key"
        :href="`/${key}/users/${source}`"
        :aria-current="frontend === key ? 'page' : undefined"
        class="text-gray-600 hover:text-gray-950 aria-[current=page]:font-semibold aria-[current=page]:text-gray-950"
        >{{ label }}</a
      >
    </nav>
    <nav aria-label="Data source" class="flex flex-wrap items-center gap-2 text-sm">
      <span class="mr-1 font-medium">Data source</span>
      <a
        v-for="(label, key) in sources"
        :key="key"
        :href="`/${frontend}/users/${key}`"
        :aria-current="source === key ? 'page' : undefined"
        class="rounded-md border border-gray-300 px-3 py-1 hover:bg-gray-50 aria-[current=page]:bg-gray-900 aria-[current=page]:text-white"
        >{{ label }}</a
      >
    </nav>

    <section id="directory" aria-label="User directory" class="space-y-4">
      <div class="flex items-center justify-between gap-4">
        <h2 class="text-lg font-semibold">Users</h2>
        <button
          type="button"
          class="rounded-md border border-gray-300 px-3 py-2 text-sm font-medium hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-offset-2"
          @click="router.reload({ only: ['users'] })"
        >
          Reload users
        </button>
      </div>

      <slot />
    </section>
    <TwoTables
      v-if="active && inactive"
      :frontend="frontend"
      :active="active"
      :inactive="inactive"
    />
  </main>
</template>

<script setup lang="ts">
import TwoTables from './TwoTables.vue'
import type { DataTableValue } from '@merq/datatable/vue'
import { Head, router } from '@inertiajs/vue3'
import { frontends, sources, type Frontend, type Source } from '../../examples'

defineProps<{
  frontend: Frontend
  active?: DataTableValue
  inactive?: DataTableValue
  source: Source
}>()
</script>
