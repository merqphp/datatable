import { defineConfig } from 'vitepress'

export default defineConfig({
  title: 'DataTable',
  description: 'Headless tables for Laravel and Inertia.',
  lang: 'en-US',
  // Keep the earlier guides out of the published documentation pending review.
  srcExclude: [
    'actions.md',
    'column-settings.md',
    'data-sources.md',
    'frontend-table.md',
    'row-selection.md',
    'search-and-filters.md',
  ],
  themeConfig: {
    sidebar: [
      {
        text: 'Essentials',
        items: [
          { text: 'Introduction', link: '/' },
          { text: 'Installation', link: '/installation' },
          { text: 'Basics', link: '/basics' },
          { text: 'Columns', link: '/columns' },
        ],
      },
      {
        text: 'Advanced concepts',
        items: [{ text: 'Custom columns', link: '/advanced/custom-columns' }],
      },
    ],
    search: {
      provider: 'local',
    },
  },
})
