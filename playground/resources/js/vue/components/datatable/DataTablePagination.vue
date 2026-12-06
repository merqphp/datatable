<template>
  <DataTablePagination
    aria-label="Table pagination"
    class="mt-4 flex flex-wrap items-center justify-between gap-4 text-sm"
  >
    <DataTablePaginationStatus v-slot="{ from, to, total }">
      <p>{{ from ?? 0 }}–{{ to ?? 0 }} of {{ total }} rows</p>
    </DataTablePaginationStatus>
    <div class="flex flex-wrap items-center gap-4">
      <DataTablePerPage v-slot="{ modelValue, options, update }">
        <label class="flex items-center gap-2">
          Rows per page
          <select
            aria-label="Rows per page"
            class="rounded-md border border-gray-300 px-2 py-1.5"
            :value="modelValue"
            @change="update(Number(($event.target as HTMLSelectElement).value))"
          >
            <option v-for="option in options" :value="option">
              {{ option }}
            </option>
          </select>
        </label>
      </DataTablePerPage>
      <DataTablePaginationStatus v-slot="{ currentPage, lastPage }">
        <span>Page {{ currentPage }} of {{ lastPage }}</span>
      </DataTablePaginationStatus>
      <DataTablePaginationFirst
        class="rounded-md border border-gray-300 px-3 py-1.5 disabled:opacity-40"
        >First</DataTablePaginationFirst
      >
      <DataTablePaginationPrevious
        class="rounded-md border border-gray-300 px-3 py-1.5 disabled:opacity-40"
        >Previous</DataTablePaginationPrevious
      >
      <DataTablePaginationNext
        class="rounded-md border border-gray-300 px-3 py-1.5 disabled:opacity-40"
        >Next</DataTablePaginationNext
      >
      <DataTablePaginationLast
        class="rounded-md border border-gray-300 px-3 py-1.5 disabled:opacity-40"
        >Last</DataTablePaginationLast
      >
      <DataTableGoToPage :id="formId" @submit="open = false">
        <Popover v-model:open="open" presentation="popover">
          <PopoverTrigger type="button" class="rounded-md border border-gray-300 px-3 py-1.5"
            >Go to</PopoverTrigger
          >
          <PopoverContent
            align="end"
            :side-offset="6"
            :collision-padding="8"
            initial-focus="input"
            class="z-50 grid gap-2 rounded-lg border border-slate-200 bg-white p-3 text-sm text-slate-900 shadow-lg"
          >
            <PopoverTitle class="font-semibold">Go to page</PopoverTitle>
            <div class="flex items-center gap-2">
              <DataTablePaginationInput
                :form="formId"
                aria-label="Page number"
                class="w-20 rounded-md border border-gray-300 px-2 py-1.5"
              />
              <button
                :form="formId"
                type="submit"
                class="rounded-md border border-gray-300 px-3 py-1.5"
              >
                Go
              </button>
            </div>
          </PopoverContent>
        </Popover>
      </DataTableGoToPage>
    </div>
  </DataTablePagination>
</template>

<script setup lang="ts">
import { ref, useId } from 'vue'
import { Popover, PopoverContent, PopoverTitle, PopoverTrigger } from '@ui-sdk/vue/popover'
import {
  DataTablePagination,
  DataTableGoToPage,
  DataTablePaginationInput,
  DataTablePaginationFirst,
  DataTablePaginationLast,
  DataTablePaginationStatus,
  DataTablePaginationPrevious,
  DataTablePaginationNext,
  DataTablePerPage,
} from '@merq/datatable/vue'

const formId = useId()
const open = ref(false)
</script>
