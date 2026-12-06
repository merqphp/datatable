<template>
  <main class="mx-auto max-w-7xl space-y-6 p-6 text-gray-950">
    <Head title="Two tables" />
    <h1 class="text-2xl font-semibold">Two tables</h1>
    <section aria-label="Active users">
      <h2 class="text-lg font-semibold">Active users</h2>
      <component
        :is="tableComponent"
        :table="active"
        :reload-only="['active']"
        aria-label="Active users"
      />
    </section>
    <section aria-label="Inactive users">
      <h2 class="text-lg font-semibold">Inactive users</h2>
      <component
        :is="tableComponent"
        :table="inactive"
        :reload-only="['inactive']"
        aria-label="Inactive users"
      />
    </section>
  </main>
</template>

<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import { computed } from 'vue'
import type { DataTableValue } from '@merq/datatable/vue'
import type { Frontend } from '../../examples'
import DataTable from '../components/datatable/DataTable.vue'
import RekaDataTable from '../components/reka/DataTable.vue'

const props = defineProps<{
  active: DataTableValue
  inactive: DataTableValue
  frontend: Frontend
}>()
const tableComponent = computed(() => (props.frontend === 'vue-reka' ? RekaDataTable : DataTable))
</script>
