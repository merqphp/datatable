<template>
  <UsersLayout frontend="vue-reka" :source="source" :active="active" :inactive="inactive">
    <DataTable
      :table="users"
      :default-selection="defaultSelection"
      :reload-only="['users']"
      aria-label="Users"
    />
  </UsersLayout>
</template>

<script setup lang="ts">
import type { DataTableRootProps, DataTableValue } from '@merq/datatable/vue/reka'
import type { Source } from '../../../examples'
import type { User } from '../../../types'
import UsersLayout from '../../components/UsersLayout.vue'
import { DataTable } from '@/Components/DataTable/vue/reka'

defineProps<{
  users: DataTableValue<User>
  active?: DataTableValue
  inactive?: DataTableValue
  source: Source
  defaultSelection?: DataTableRootProps['defaultSelection']
}>()
</script>
