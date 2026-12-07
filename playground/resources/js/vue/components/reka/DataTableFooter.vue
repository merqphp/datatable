<template>
  <Footer v-slot="{ columns }" class="border-t border-gray-300 bg-gray-50 font-semibold">
    <tr>
      <td v-if="selection.enabled" />
      <DataTableFooterCell
        v-for="column in columns"
        :key="column.id"
        :column="column"
        class="px-3 py-2"
      />
      <td v-if="commands.hasRowActions" />
    </tr>
  </Footer>
</template>

<script setup lang="ts">
import {
  useDataTableCommands,
  useDataTableSelection,
  DataTableFooter as Footer,
  DataTableFooterCell,
} from '@merq/datatable/vue/reka'

const selection = useDataTableSelection()

const commands = useDataTableCommands()
</script>
