<template>
  <section id="two-tables" aria-labelledby="two-tables-title" class="space-y-4">
    <h2 id="two-tables-title" class="text-xl font-semibold">Two tables</h2>
    <div class="grid gap-6 xl:grid-cols-2">
      <section class="min-w-0 space-y-3" aria-label="Active users">
        <h3 class="font-semibold">Active users</h3>
        <component
          :is="tableComponent"
          :table="active"
          :reload-only="['active']"
          aria-label="Active users"
        />
      </section>
      <section class="min-w-0 space-y-3" aria-label="Inactive users">
        <h3 class="font-semibold">Inactive users</h3>
        <component
          :is="tableComponent"
          :table="inactive"
          :reload-only="['inactive']"
          aria-label="Inactive users"
        />
      </section>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import type { DataTableValue } from '@merq/datatable/vue'
import type { Frontend } from '../../examples'
import { DataTable } from '@/Components/DataTable/vue'
import { DataTable as RekaDataTable } from '@/Components/DataTable/vue/reka'

const props = defineProps<{
  active: DataTableValue
  inactive: DataTableValue
  frontend: Frontend
}>()
const tableComponent = computed(() => (props.frontend === 'vue-reka' ? RekaDataTable : DataTable))
</script>
