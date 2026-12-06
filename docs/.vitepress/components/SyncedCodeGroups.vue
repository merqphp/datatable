<template>
  <div @change="syncSelection"><slot /></div>
</template>

<script setup lang="ts">
// VitePress handles the clicked tab. Update its peers without clicking or scrolling to them.
function syncSelection(event: Event) {
  const selected = event.target
  if (
    !(selected instanceof HTMLInputElement) ||
    !selected.matches('.vp-code-group > .tabs > input[type=radio]')
  )
    return

  const title = selected.labels?.[0]?.dataset.title
  const container = event.currentTarget as HTMLElement
  if (!title) return

  for (const group of container.querySelectorAll('.vp-code-group')) {
    if (group.contains(selected)) continue
    const tabs = Array.from(group.querySelectorAll<HTMLInputElement>(':scope > .tabs > input'))
    const index = tabs.findIndex((tab) => tab.labels?.[0]?.dataset.title === title)
    const blocks = group.querySelector(':scope > .blocks')?.children
    if (index < 0 || !blocks?.[index]) continue

    tabs[index].checked = true
    Array.from(blocks).forEach((block, i) => block.classList.toggle('active', i === index))
  }
}
</script>
