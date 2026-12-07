<template>
  <thead>
    <tr>
      <th v-if="selection.enabled" scope="col" class="w-12 px-3 text-left">
        <DataTableSelectionMenu />
      </th>
      <DataTableHeading v-for="column in columns" :key="column.id" :column="column" />
      <th v-if="commands.hasRowActions" scope="col" class="w-[120px]">Actions</th>
    </tr>
  </thead>
</template>

<script setup lang="ts">
import {
  useDataTableCommands,
  useDataTableSelection,
  type DataTableColumnValue,
} from '@merq/datatable/vue/reka'
import DataTableSelectionMenu from './DataTableSelectionMenu.vue'
import DataTableHeading from './DataTableHeading.vue'

defineProps<{ columns: DataTableColumnValue[] }>()
const selection = useDataTableSelection()

const commands = useDataTableCommands()
</script>
