<template>
  <thead>
    <tr>
      <DataTableHeading v-for="column in columns" :key="column.id" :column="column" />
    </tr>
  </thead>
</template>

<script setup lang="ts">
import type { DataTableColumnValue } from '@merq/datatable/vue/reka'
import DataTableHeading from './DataTableHeading.vue'

defineProps<{ columns: DataTableColumnValue[] }>()
</script>
