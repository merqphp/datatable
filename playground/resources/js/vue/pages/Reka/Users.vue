<template>
  <UsersLayout frontend="vue-reka" :source="source">
    <DataTable :table="users" :reload-only="['users']" aria-label="Users" />
  </UsersLayout>
</template>

<script setup lang="ts">
import type { DataTableValue } from '@merq/datatable/vue/reka'
import type { Source } from '../../../examples'
import type { User } from '../../../types'
import UsersLayout from '../../components/UsersLayout.vue'
import DataTable from '../../components/reka/DataTable.vue'

defineProps<{ users: DataTableValue<User>; source: Source }>()
</script>
