<template>
  <UsersLayout frontend="vue" :source="source">
    <DataTable :table="users" :reload-only="['users']" aria-label="Users" />
  </UsersLayout>
</template>

<script setup lang="ts">
import type { DataTableValue } from '@merq/datatable/vue'
import type { Source } from '../../examples'
import type { User } from '../../types'
import UsersLayout from '../components/UsersLayout.vue'
import DataTable from '../components/datatable/DataTable.vue'

defineProps<{ users: DataTableValue<User>; source: Source }>()
</script>
