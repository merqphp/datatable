<template>
  <component v-if="cell.link" :is="cell.link.external ? 'a' : Link" :href="cell.link.href">
    <component :is="component" v-bind="cell.props" />
  </component>
  <component v-else :is="component" v-bind="cell.props" />
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { computed } from 'vue'
import { resolveComponent } from '../shared/components'
import { useDataTableComponents } from './components'
import type { DataTableCellContentProps } from './types'

defineOptions({ inheritAttrs: false })

const props = defineProps<DataTableCellContentProps>()

const components = useDataTableComponents()

const component = computed(() => resolveComponent(components, props.cell.component))
</script>
