<template>
  <thead>
    <tr>
      <th v-if="selection.enabled" scope="col" class="px-3 text-left">
        <DataTableSelectionMenu />
      </th>
      <DataTableHeading v-for="column in columns" :key="column.id" :column="column" />
    </tr>
  </thead>
</template>

<script setup lang="ts">
import { useDataTableSelection, type DataTableColumnValue } from '@merq/datatable/vue/reka'
import DataTableSelectionMenu from './DataTableSelectionMenu.vue'
import DataTableHeading from './DataTableHeading.vue'

defineProps<{ columns: DataTableColumnValue[] }>()
const selection = useDataTableSelection()
</script>
