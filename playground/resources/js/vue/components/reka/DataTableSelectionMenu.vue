<template>
  <PopoverRoot>
    <PopoverTrigger
      type="button"
      :aria-label="`Row selection. ${state}`"
      class="inline-flex min-h-8 items-center gap-1 rounded pr-1 hover:bg-slate-100"
    >
      <span
        aria-hidden="true"
        class="selection-checkbox"
        :data-state="
          selection.allSelected ? 'checked' : selection.hasSelection ? 'mixed' : 'unchecked'
        "
      />
      <span aria-hidden="true" class="text-xs text-slate-600">▾</span>
    </PopoverTrigger>
    <PopoverPortal>
      <PopoverContent
        align="start"
        :side-offset="4"
        :collision-padding="8"
        aria-label="Row selection"
        class="z-50 grid min-w-36 rounded-md border border-slate-200 bg-white p-1 text-sm text-slate-900 shadow-lg"
      >
        <PopoverClose
          type="button"
          class="rounded px-3 py-2 text-left hover:bg-slate-100"
          @click="selection.selectAll()"
        >
          Select all
        </PopoverClose>
        <PopoverClose
          type="button"
          class="rounded px-3 py-2 text-left hover:bg-slate-100 disabled:opacity-40"
          :disabled="!selection.availableCount"
          @click="selection.selectPage()"
        >
          Select visible
        </PopoverClose>
        <PopoverClose
          v-if="selection.hasSelection"
          type="button"
          class="rounded px-3 py-2 text-left hover:bg-slate-100"
          @click="selection.clear()"
        >
          Clear selection
        </PopoverClose>
      </PopoverContent>
    </PopoverPortal>
  </PopoverRoot>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useDataTableSelection } from '@merq/datatable/vue/reka'
import { PopoverRoot, PopoverTrigger, PopoverContent, PopoverClose, PopoverPortal } from 'reka-ui'

const selection = useDataTableSelection()
const state = computed(() =>
  selection.value.allSelected
    ? 'All selected'
    : selection.value.hasSelection
      ? 'Partially selected'
      : 'None selected',
)
</script>
