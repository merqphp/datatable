<template>
  <Row
    :row="row"
    class="border-b border-gray-200 data-[highlight=inactive]:bg-slate-50 data-[highlight=inactive]:text-slate-600"
    v-slot="{ cells }"
  >
    <td v-if="selection.enabled" class="px-3">
      <DataTableSelectionCheckbox :row="row" class="selection-checkbox" />
    </td>
    <DataTableCell v-for="cell in cells" :key="cell.column" :cell="cell" />
    <td v-if="commands.hasRowActions" class="px-3">
      <DataTableActions :actions="commands.actions(row)" />
    </td>
  </Row>
</template>

<script setup lang="ts">
import DataTableActions from '../DataTableActions.vue'
import {
  useDataTableCommands,
  useDataTableSelection,
  DataTableRow as Row,
  DataTableSelectionCheckbox,
  type DataTableRowValue,
} from '@merq/datatable/vue/reka'
import DataTableCell from './DataTableCell.vue'

defineProps<{ row: DataTableRowValue }>()
const selection = useDataTableSelection()

const commands = useDataTableCommands()
</script>
