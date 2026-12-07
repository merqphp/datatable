<template>
  <fieldset :disabled="layout.busy" class="grid gap-2">
    <div class="grid max-h-[min(50dvh,20rem)] gap-1 overflow-y-auto">
      <label
        v-for="column in layout.columns"
        :key="column.id"
        class="flex cursor-pointer items-center gap-2 rounded px-2 py-1 hover:bg-slate-50"
      >
        <input type="checkbox" :checked="column.visible" @change="column.toggle()" />
        {{ column.title }}
      </label>
    </div>
    <div class="grid gap-1 border-t border-slate-200 pt-2">
      <component
        :is="closeButton"
        type="button"
        class="rounded-md border border-gray-300 px-2.5 py-1 font-medium hover:bg-slate-50"
        @click="layout.save()"
        >Save layout</component
      >
      <component
        :is="closeButton"
        type="button"
        class="rounded px-2 py-1 text-slate-600 hover:bg-slate-50"
        @click="layout.resetWidths()"
        >Restore widths</component
      >
      <component
        :is="closeButton"
        type="button"
        class="rounded px-2 py-1 text-slate-600 hover:bg-slate-50"
        @click="layout.reset()"
        >Restore full layout</component
      >
    </div>
  </fieldset>
</template>

<script setup lang="ts">
import type { TableLayoutControl } from '@merq/datatable/vue'
import type { Component } from 'vue'

defineProps<{ layout: TableLayoutControl; closeButton: Component }>()
</script>
