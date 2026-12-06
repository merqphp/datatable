<template>
  <main class="mx-auto max-w-5xl space-y-6 p-6 text-gray-950">
    <h1 class="text-2xl font-semibold">Component composition</h1>
    <DataTableRoot :table="table" v-model:selection="selection" v-slot="{ columns, rows }">
      <DataTableSelectionCheckbox>
        <template #render="{ props }"><input v-bind="props" data-composed="selection" /></template>
      </DataTableSelectionCheckbox>
      <DataTableSearchInput aria-label="Search">
        <template #render="{ props }">
          <input v-bind="props" data-composed="search" />
        </template>
      </DataTableSearchInput>
      <DataTableClearFilterButton>
        <template #render="{ props }">
          <button v-bind="props" data-composed="clear">Clear filters</button>
        </template>
      </DataTableClearFilterButton>
      <table aria-label="Composition" class="w-full border-collapse text-left text-sm">
        <thead>
          <tr>
            <DataTableHeading :column="columns[0]!" class="border-b-2 border-gray-300 px-4 py-3">
              <template #render="{ props, children }">
                <th v-bind="props" data-composed="heading"><component :is="children" /></th>
              </template>
            </DataTableHeading>
          </tr>
        </thead>
        <tbody>
          <DataTableRow v-if="rows[0]" :row="rows[0]" class="border-b border-gray-200">
            <template #render="{ props, children }">
              <CustomRow v-bind="props"><component :is="children" /></CustomRow>
            </template>
            <template #default="{ cells }">
              <DataTableCell
                ref="cellRef"
                :cell="cells[0]!"
                class="cursor-pointer px-4 py-3"
                tabindex="0"
                @click="parentClicks++"
              >
                <template #render="{ props, children }">
                  <td
                    v-bind="props"
                    ref="childRef"
                    data-composed="cell"
                    class="font-medium"
                    @click="childClicks++"
                  >
                    <strong><component :is="children" /></strong>
                  </td>
                </template>
              </DataTableCell>
            </template>
          </DataTableRow>
        </tbody>
      </table>
    </DataTableRoot>
    <button
      type="button"
      class="rounded-md border border-gray-300 px-3 py-2 text-sm"
      @click="focusCell"
    >
      Focus cell
    </button>
    <p>Parent clicks: {{ parentClicks }}; child clicks: {{ childClicks }}</p>
    <p>{{ refsMatch ? 'Refs point to cell' : 'Refs unchecked' }}</p>
  </main>
</template>

<script setup lang="ts">
import {
  DataTableClearFilterButton,
  DataTableSearchInput,
  type DataTableValue,
  type DataTableSelectionValue,
  DataTableSelectionCheckbox,
  DataTableCell,
  DataTableHeading,
  DataTableRoot,
  DataTableRow,
} from '@merq/datatable/vue'
import { h, ref, useTemplateRef, type FunctionalComponent, type HTMLAttributes } from 'vue'
const props = defineProps<{ table: DataTableValue }>()

const CustomRow: FunctionalComponent<HTMLAttributes> = (props, { slots }) =>
  h('tr', { ...props, 'data-composed': 'row' }, slots.default?.())

const cellRef = useTemplateRef('cellRef')
const childRef = useTemplateRef('childRef')

const selection = ref<DataTableSelectionValue>({
  mode: 'explicit',
  keys: ['ada'],
  scope: props.table.selectionScope!,
})
const parentClicks = ref(0)
const childClicks = ref(0)
const refsMatch = ref(false)

function focusCell() {
  refsMatch.value = childRef.value !== null && cellRef.value?.$el === childRef.value
  cellRef.value?.$el.focus()
}
</script>
